<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\Database;
use App\Core\Exceptions\BusinessException;
use App\Core\Request;
use App\Core\Response;
use App\Services\AuditService;
use App\Services\CrmSchemaService;
use App\Validators\Validator;

/**
 * نظرسنجی‌ها — /admin/surveys
 *
 * Surveys, their questions, and the real answers customers left after an
 * appointment. Every count and average below is a direct aggregate over
 * survey_responses / survey_answers; an empty survey renders the empty state
 * rather than a zero that looks like a measurement.
 */
final class SurveyController extends BaseController
{
    public const QUESTION_TYPES = [
        'RATING' => 'امتیاز (۱ تا ۵)',
        'NPS'    => 'NPS (۰ تا ۱۰)',
        'CHOICE' => 'چندگزینه‌ای',
        'TEXT'   => 'پاسخ متنی',
    ];

    public function index(Request $request): Response
    {
        $this->authorize('customers.view');
        CrmSchemaService::ensure();

        $db = Database::instance();

        $surveys = $db->select(
            "SELECT s.id, s.title, s.description, s.trigger_event, s.status, s.created_at,
                    (SELECT COUNT(*) FROM survey_questions q WHERE q.survey_id = s.id) AS question_count,
                    (SELECT COUNT(*) FROM survey_responses r WHERE r.survey_id = s.id) AS response_count,
                    (SELECT AVG(r2.score) FROM survey_responses r2
                      WHERE r2.survey_id = s.id AND r2.score IS NOT NULL) AS avg_score,
                    (SELECT MAX(r3.submitted_at) FROM survey_responses r3 WHERE r3.survey_id = s.id) AS last_response_at
               FROM surveys s
              ORDER BY s.status = 'ACTIVE' DESC, s.created_at DESC"
        );

        $totals = $db->selectOne(
            'SELECT COUNT(*) AS responses, AVG(score) AS avg_score,
                    COUNT(DISTINCT customer_id) AS customers
               FROM survey_responses'
        ) ?? ['responses' => 0, 'avg_score' => null, 'customers' => 0];

        return $this->view('admin/surveys/index', [
            'title'   => 'نظرسنجی‌ها',
            'surveys' => $surveys,
            'totals'  => $totals,
            'types'   => self::QUESTION_TYPES,
            'activeSurveys' => count(array_filter($surveys, static fn ($s) => $s['status'] === 'ACTIVE')),
        ]);
    }

    /** Per-survey results: every question broken down over the real answers. */
    public function show(Request $request, string $id): Response
    {
        $this->authorize('customers.view');
        CrmSchemaService::ensure();

        $db      = Database::instance();
        $surveyId = (int)$id;

        $survey = $db->selectOne('SELECT * FROM surveys WHERE id = :s', ['s' => $surveyId]);
        if ($survey === null) {
            $this->notFound('نظرسنجی موردنظر یافت نشد.');
        }

        $questions = $db->select(
            'SELECT id, question, type, options, is_required, sort_order
               FROM survey_questions WHERE survey_id = :s ORDER BY sort_order, id',
            ['s' => $surveyId]
        );

        foreach ($questions as $i => $q) {
            $qid = (int)$q['id'];

            $stats = $db->selectOne(
                'SELECT COUNT(*) AS answered,
                        AVG(a.answer_value) AS avg_value,
                        MIN(a.answer_value) AS min_value,
                        MAX(a.answer_value) AS max_value
                   FROM survey_answers a WHERE a.question_id = :q',
                ['q' => $qid]
            ) ?? [];

            $breakdown = [];
            $texts     = [];
            if (in_array($q['type'], ['RATING', 'NPS'], true)) {
                $breakdown = $db->select(
                    'SELECT a.answer_value AS bucket, COUNT(*) AS n
                       FROM survey_answers a
                      WHERE a.question_id = :q AND a.answer_value IS NOT NULL
                      GROUP BY a.answer_value ORDER BY a.answer_value',
                    ['q' => $qid]
                );
            } elseif ($q['type'] === 'CHOICE') {
                $breakdown = $db->select(
                    "SELECT a.answer_text AS bucket, COUNT(*) AS n
                       FROM survey_answers a
                      WHERE a.question_id = :q AND a.answer_text IS NOT NULL AND a.answer_text <> ''
                      GROUP BY a.answer_text ORDER BY n DESC",
                    ['q' => $qid]
                );
            } else {
                $texts = $db->select(
                    "SELECT a.answer_text, r.submitted_at,
                            CONCAT(c.first_name, ' ', c.last_name) AS customer_name
                       FROM survey_answers a
                       JOIN survey_responses r ON r.id = a.response_id
                       LEFT JOIN customers c ON c.id = r.customer_id
                      WHERE a.question_id = :q AND a.answer_text IS NOT NULL AND a.answer_text <> ''
                      ORDER BY r.submitted_at DESC LIMIT 20",
                    ['q' => $qid]
                );
            }

            $questions[$i]['stats']     = $stats;
            $questions[$i]['breakdown'] = $breakdown;
            $questions[$i]['texts']     = $texts;
            $questions[$i]['choices']   = $this->decodeOptions($q['options']);
        }

        $responses = $db->select(
            "SELECT r.id, r.score, r.submitted_at, r.customer_id, r.appointment_id,
                    CONCAT(c.first_name, ' ', c.last_name) AS customer_name, c.mobile,
                    a.code AS appointment_code, a.appointment_date, a.status AS appointment_status,
                    CONCAT(st.first_name, ' ', st.last_name) AS staff_name
               FROM survey_responses r
               LEFT JOIN customers c ON c.id = r.customer_id
               LEFT JOIN appointments a ON a.id = r.appointment_id
               LEFT JOIN staff st ON st.id = a.staff_id
              WHERE r.survey_id = :s
              ORDER BY r.submitted_at DESC
              LIMIT 50",
            ['s' => $surveyId]
        );

        $summary = $db->selectOne(
            'SELECT COUNT(*) AS responses, AVG(score) AS avg_score,
                    COUNT(DISTINCT customer_id) AS customers,
                    COUNT(appointment_id) AS linked_appointments
               FROM survey_responses WHERE survey_id = :s',
            ['s' => $surveyId]
        ) ?? [];

        return $this->view('admin/surveys/show', [
            'title'     => $survey['title'],
            'survey'    => $survey,
            'questions' => $questions,
            'responses' => $responses,
            'summary'   => $summary,
            'types'     => self::QUESTION_TYPES,
        ]);
    }

    /** Create a survey together with its questions, in one transaction. */
    public function store(Request $request): Response
    {
        $this->authorize('customers.edit');
        CrmSchemaService::ensure();

        $data = Validator::validate(
            [
                'title'         => $request->str('title'),
                'description'   => $request->str('description'),
                'trigger_event' => $request->str('trigger_event'),
            ],
            [
                'title'         => 'required|string|max:150',
                'description'   => 'nullable|string|max:255',
                'trigger_event' => 'nullable|string|max:60',
            ],
            [
                'title'         => 'عنوان نظرسنجی',
                'description'   => 'توضیح',
                'trigger_event' => 'رویداد شروع‌کننده',
            ]
        );

        $questionTexts = (array)$request->input('question', []);
        $questionTypes = (array)$request->input('question_type', []);
        $questionOpts  = (array)$request->input('question_options', []);

        $questions = [];
        foreach ($questionTexts as $i => $text) {
            $text = trim((string)$text);
            if ($text === '') {
                continue;
            }
            $type = strtoupper((string)($questionTypes[$i] ?? 'RATING'));
            if (!array_key_exists($type, self::QUESTION_TYPES)) {
                $type = 'RATING';
            }
            $options = null;
            if ($type === 'CHOICE') {
                $parts = array_values(array_filter(array_map(
                    'trim',
                    preg_split('/[\r\n,،]+/u', (string)($questionOpts[$i] ?? '')) ?: []
                ), static fn ($v) => $v !== ''));
                if ($parts === []) {
                    return $this->back('error', 'برای سؤال چندگزینه‌ای «' . mb_substr($text, 0, 40) . '» باید گزینه‌ها را وارد کنید.');
                }
                $options = json_encode($parts, JSON_UNESCAPED_UNICODE);
            }
            $questions[] = [
                'question'    => mb_substr($text, 0, 255),
                'type'        => $type,
                'options'     => $options,
                'is_required' => 1,
                'sort_order'  => count($questions),
            ];
        }

        if ($questions === []) {
            return $this->back('error', 'حداقل یک سؤال برای نظرسنجی لازم است.');
        }

        $db = Database::instance();
        $surveyId = $db->transaction(function () use ($db, $data, $questions): int {
            $sid = $db->insert('surveys', [
                'title'         => $data['title'],
                'description'   => $data['description'] ?: null,
                'trigger_event' => $data['trigger_event'] ?: null,
                'status'        => 'ACTIVE',
            ]);
            foreach ($questions as $q) {
                $db->insert('survey_questions', array_merge($q, ['survey_id' => $sid]));
            }
            return $sid;
        });

        AuditService::log('survey_created', 'surveys', $surveyId, null, [
            'title' => $data['title'], 'questions' => count($questions),
        ]);

        return $this->redirect('/admin/surveys/' . $surveyId, 'success', 'نظرسنجی ساخته شد.');
    }

    /** Activate / deactivate one survey. */
    public function toggle(Request $request, string $id): Response
    {
        $this->authorize('customers.edit');
        CrmSchemaService::ensure();

        $db       = Database::instance();
        $surveyId = (int)$id;
        $survey   = $db->selectOne('SELECT id, title, status FROM surveys WHERE id = :s', ['s' => $surveyId]);
        if ($survey === null) {
            $this->notFound('نظرسنجی موردنظر یافت نشد.');
        }

        $next = $survey['status'] === 'ACTIVE' ? 'INACTIVE' : 'ACTIVE';
        $db->update('surveys', ['status' => $next], 'id = :s', ['s' => $surveyId]);
        AuditService::log('survey_status_changed', 'surveys', $surveyId, $survey, ['status' => $next]);

        return $this->back('success', $next === 'ACTIVE' ? 'نظرسنجی فعال شد.' : 'نظرسنجی غیرفعال شد.');
    }

    /* ------------------------------------------------------------------ */

    /** survey_questions.options is free-form JSON; tolerate anything else. */
    private function decodeOptions(mixed $raw): array
    {
        if (!is_string($raw) || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return array_values(array_map(static fn ($v) => (string)$v, $decoded));
        }
        return array_values(array_filter(array_map('trim', explode(',', $raw)), static fn ($v) => $v !== ''));
    }
}

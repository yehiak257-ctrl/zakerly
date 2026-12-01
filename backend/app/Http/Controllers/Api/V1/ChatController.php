<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Chat\AskQuestionRequest;
use App\Models\Conversation;
use App\Models\Subject;
use App\Services\AiService;
use App\Services\ChatService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    // الكلمة اللي الموديل بيرجعها لما الإجابة مش موجودة في الملفات
    private const NOT_FOUND = 'NOT_FOUND';

    public function ask(AskQuestionRequest $request, Subject $subject, ChatService $chat, AiService $ai)
    {
        // المستخدم لازم يكون صاحب المادة (الـ Policy بتتأكد)
        Gate::authorize('view', $subject);

        $question = $request->validated('question');

        // هل السؤال عربي؟ بنستخدمها علشان نرد بنفس اللغة لو الإجابة مش موجودة
        $isArabic = (bool) preg_match('/\p{Arabic}/u', $question);

        // الخطوة 1: نجيب المحادثة القديمة أو نعمل واحدة جديدة
        $conversation = $this->findOrCreateConversation($request, $subject, $question);

        // الخطوة 2: آخر 6 رسائل قبل السؤال ده (من الأقدم للأحدث)
        $history = $conversation->messages()->latest('id')->take(6)->get()->reverse()->values();

        // نحولهم لنص واحد، كل رسالة في سطر: "user: ..." أو "assistant: ..."
        $conversationText = '';
        foreach ($history as $oldMessage) {
            $conversationText = $conversationText.$oldMessage->role.': '.$oldMessage->content."\n";
        }

        // الخطوة 3: نحفظ سؤال المستخدم في الداتابيز
        $conversation->messages()->create([
            'role' => 'user',
            'content' => $question,
        ]);

        // لو الرسالة تحية بس، نرد رد جاهز بنفس اللغة من غير بحث ولا موديل
        if ($this->isGreeting($question)) {
            if ($isArabic) {
                return $this->reply($conversation, 'أهلاً! اسألني أي سؤال عن ملفاتك.');
            }

            return $this->reply($conversation, 'Hi! Ask me anything about your files.');
        }

        // الخطوة 4: نظبط السؤال اللي هنبحث بيه
        $searchQuestion = $this->makeSearchQuestion($ai, $question, $history, $conversationText);

        // الخطوة 5: نبحث في ملفات المادة عن أقرب أجزاء للسؤال
        $chunks = $chat->search($subject, $searchQuestion);

        if ($chunks->isEmpty()) {
            if ($isArabic) {
                return $this->reply($conversation, 'مفيش ملفات جاهزة في المادة دي لسه.');
            }

            return $this->reply($conversation, 'There are no ready files in this subject yet.');
        }

        // نجمع الأجزاء في نص واحد بينهم خط فاصل
        $context = $chunks->pluck('content')->implode("\n---\n");

        // الخطوة 6: نبعت للموديل النص + المحادثة + السؤال
        $instructions = 'You answer questions using ONLY the provided text. '
            .'The previous conversation is only to understand follow-up questions, it is NOT a source of facts. '
            .'If the answer is not in the text, reply with exactly: '.self::NOT_FOUND.' '
            .'Always answer in the same language as the question. '
            .'Do NOT start with phrases like "based on the text" or "according to the context". '
            .'Do NOT use markdown: no asterisks, no bullet symbols, no bold. '
            .'Format: the first line is a short title of what the user asked about, followed by a colon. '
            .'Never use question numbers or labels from the text as the title. '
            .'Then a new line, then the answer in short plain lines. '
            .'Use numbers (1. 2. 3.) for lists. Keep English technical terms in English.';

        $prompt = "النص:\n{$context}\n\nالمحادثة السابقة:\n{$conversationText}\n\nالسؤال: {$question}";

        $answer = $ai->ask($prompt, $instructions);

        // لو الموديل قال NOT_FOUND نرد برسالة مترجمة وبدون مصادر
        if (str_contains($answer, self::NOT_FOUND)) {
            if ($isArabic) {
                return $this->reply($conversation, 'مش لاقيها في الملفات');
            }

            return $this->reply($conversation, 'I could not find it in your files.');
        }

        // الخطوة 7: نجهز المصادر (اسم الملف + الجزء) ونرجع الرد
        $sources = [];
        foreach ($chunks as $chunk) {
            $sources[] = [
                'document' => $chunk->document->name,
                'content' => $chunk->content,
            ];
        }

        return $this->reply($conversation, $answer, $sources);
    }

    // هل الرسالة تحية بس؟ (hi, hello, سلام...)
    private function isGreeting(string $text): bool
    {
        // نشيل علامات الترقيم والمسافات الزيادة ونخلي الحروف صغيرة
        $clean = mb_strtolower(trim($text));
        $clean = preg_replace('/[^\p{L}\p{N}\s]/u', '', $clean);
        $clean = trim($clean);

        $greetings = [
            'hi', 'hello', 'hey', 'good morning', 'good evening',
            'سلام', 'السلام عليكم', 'اهلا', 'أهلا', 'مرحبا', 'ازيك',
            'صباح الخير', 'مساء الخير', 'هاي', 'هلا',
        ];

        // نقارن الرسالة بالقائمة بالظبط
        return in_array($clean, $greetings, true);
    }

    // لو السؤال بيعتمد على الكلام اللي قبله ("ادّيني مثال") بنعيد صياغته كسؤال كامل
    // لو السؤال مستقل بنسيبه زي ما هو
    private function makeSearchQuestion(AiService $ai, string $question, $history, string $conversationText): string
    {
        // لو مفيش رسايل قبل كده، السؤال مستقل أكيد
        if ($history->isEmpty()) {
            return $question;
        }

        $instructions = 'Rewrite the last question so it can be understood alone, using the conversation. '
            .'If it is already clear and independent, return it exactly as it is. '
            .'Keep the same language. Return only the question, nothing else.';

        $prompt = "المحادثة:\n{$conversationText}\n\nآخر سؤال: {$question}";

        $rewritten = trim($ai->ask($prompt, $instructions));

        // لو الموديل رجع حاجة فاضية نرجع للسؤال الأصلي
        if ($rewritten === '') {
            return $question;
        }

        return $rewritten;
    }

    // لو اتبعت conversation_id نجيب المحادثة دي، غير كده نعمل واحدة جديدة
    private function findOrCreateConversation(AskQuestionRequest $request, Subject $subject, string $question): Conversation
    {
        $conversationId = $request->validated('conversation_id');

        if (! $conversationId) {
            return Conversation::create([
                'user_id' => $request->user()->id,
                'subject_id' => $subject->id,
                // عنوان المحادثة = أول 50 حرف من السؤال
                'title' => Str::limit($question, 50),
            ]);
        }

        // المحادثة لازم تكون بتاعته ومن نفس المادة، غير كده 404
        return Conversation::where('user_id', $request->user()->id)
            ->where('subject_id', $subject->id)
            ->findOrFail($conversationId);
    }

    // بنحفظ رد الموديل في الداتابيز وبنرجعه للفرونت ومعاه id المحادثة
    private function reply(Conversation $conversation, string $answer, array $sources = [])
    {
        // لو مفيش مصادر نحفظ null بدل array فاضية
        $sourcesToSave = null;
        if (count($sources) > 0) {
            $sourcesToSave = $sources;
        }

        $conversation->messages()->create([
            'role' => 'assistant',
            'content' => $answer,
            'sources' => $sourcesToSave,
        ]);

        return response()->json([
            'data' => [
                'conversation_id' => $conversation->id,
                'answer' => $answer,
                'sources' => $sources,
            ],
        ]);
    }
}

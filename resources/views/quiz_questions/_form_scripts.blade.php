<x-page-script name="quiz-questions-form-scripts" :data="[
        'initialAnswerCount' => $initialAnswerCount,
        'imageRequired' => (bool) $imageRequired,
        'answer' => __('messages.answer'),
        'correct' => __('messages.correct'),
        'removeAnswer' => __('messages.remove_answer'),
    ]" />

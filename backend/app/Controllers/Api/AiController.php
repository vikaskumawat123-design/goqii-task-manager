<?php

namespace App\Controllers\Api;

use App\Services\GeminiSuggestionService;

class AiController extends ApiController
{
    public function suggestTask()
    {
        $input = $this->input();
        $rawTitle = $input['title'] ?? null;
        $rawDescription = $input['description'] ?? '';
        $title = is_string($rawTitle) ? trim($rawTitle) : '';
        $description = is_string($rawDescription) ? trim($rawDescription) : '';

        if ($title === '' || mb_strlen($title) > 150 || ! is_string($rawDescription) || mb_strlen($description) > 2000) {
            return $this->failure('Provide a title (maximum 150 characters) and a description no longer than 2,000 characters.', 422);
        }

        try {
            $suggestion = (new GeminiSuggestionService())->suggest($title, $description);
            return $this->success($suggestion, 200, null, 'AI suggestion generated. Review it before saving.');
        } catch (\RuntimeException $exception) {
            return $this->failure($exception->getMessage(), 503);
        } catch (\Throwable $exception) {
            log_message('error', 'AI suggestion failed: {message}', ['message' => $exception->getMessage()]);
            return $this->failure('AI suggestion is temporarily unavailable.', 502);
        }
    }
}

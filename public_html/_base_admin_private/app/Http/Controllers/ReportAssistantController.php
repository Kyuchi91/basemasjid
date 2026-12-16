<?php

namespace App\Http\Controllers;

use App\Domain\GeminiRequestFailed;
use App\Domain\ReportAssistant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ReportAssistantController
{
    public function __invoke(Request $request, ReportAssistant $assistant): JsonResponse
    {
        $data = $request->validate([
            'message' => ['required_without:audio', 'prohibits:audio', 'nullable', 'string', 'max:1600'],
            'audio' => ['required_without:message', 'nullable', 'file', 'max:1024'],
        ], [
            'message.required_without' => 'Taip permintaan atau rakam suara.',
            'message.prohibits' => 'Hantar satu permintaan melalui teks atau suara.',
            'message.max' => 'Permintaan teks terlalu panjang.',
            'audio.max' => 'Rakaman terlalu besar. Cuba rakaman yang lebih pendek.',
            'audio.uploaded' => 'Rakaman gagal dihantar. Cuba rakaman yang lebih pendek.',
        ]);

        if (isset($data['audio'])) {
            $audio = $data['audio'];
            $mime = match ($audio->getMimeType()) {
                'audio/webm', 'video/webm' => 'audio/webm',
                'audio/mp4', 'video/mp4', 'audio/x-m4a' => 'audio/m4a',
                'audio/ogg', 'application/ogg' => 'audio/ogg',
                default => null,
            };

            if ($mime === null) {
                return response()->json(['message' => 'Format rakaman tidak disokong. Taip permintaan anda atau cuba pelayar lain.'], 422);
            }
            $part = ['inlineData' => ['mimeType' => $mime, 'data' => base64_encode($audio->get())]];
        } else {
            $part = ['text' => $data['message']];
        }

        try {
            return response()->json($assistant->answer([$part]))->header('Cache-Control', 'no-store');
        } catch (GeminiRequestFailed $error) {
            return response()->json(['message' => $error->getMessage()], $error->getCode());
        }
    }
}

<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Api\V2\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatApiController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly ChatService $chatService)
    {
    }

    public function conversations(Request $request): JsonResponse
    {
        if (!function_exists('is_chat_enabled') || !is_chat_enabled()) {
            return $this->fail('Fitur Chat Sekolah sedang dinonaktifkan oleh Administrator.', 403);
        }

        $user = $request->user();
        $this->chatService->touchPresence($user);

        return $this->ok([
            'conversations' => $this->chatService->listConversationsFor($user),
        ]);
    }

    public function contacts(Request $request): JsonResponse
    {
        if (!function_exists('is_chat_enabled') || !is_chat_enabled()) {
            return $this->fail('Fitur Chat Sekolah sedang dinonaktifkan oleh Administrator.', 403);
        }

        $q = trim((string) $request->query('q', ''));
        $scope = trim((string) $request->query('scope', 'all'));

        return $this->ok([
            'contacts' => $this->chatService->allowedContactsFor($request->user(), $q, 50, $scope),
        ]);
    }

    public function startDirect(Request $request): JsonResponse
    {
        if (!function_exists('is_chat_enabled') || !is_chat_enabled()) {
            return $this->fail('Fitur Chat Sekolah sedang dinonaktifkan oleh Administrator.', 403);
        }

        $v = $request->validate([
            'user_id' => 'required|integer|min:1',
        ]);

        $user = $request->user();
        if ((int) $v['user_id'] === (int) $user->id) {
            return $this->fail('Tidak dapat mengirim pesan ke akun sendiri.', 422);
        }

        $convId = $this->chatService->getOrCreateDirectConversation($user, (int) $v['user_id']);
        if (!$convId) {
            return $this->fail('Anda tidak memiliki izin memulai percakapan dengan pengguna tersebut.', 403);
        }

        return $this->ok([
            'conversation_id' => (int) $convId,
            'messages' => $this->chatService->fetchMessages($user, (int) $convId),
        ]);
    }

    public function messages(Request $request, int $conversationId): JsonResponse
    {
        if (!function_exists('is_chat_enabled') || !is_chat_enabled()) {
            return $this->fail('Fitur Chat Sekolah sedang dinonaktifkan oleh Administrator.', 403);
        }

        $user = $request->user();
        if (!$this->chatService->canAccessConversation($user, $conversationId)) {
            return $this->fail('Akses percakapan ditolak.', 403);
        }

        $this->chatService->touchPresence($user);
        $afterId = max(0, (int) $request->query('after_id', 0));

        return $this->ok([
            'conversation_id' => $conversationId,
            'messages' => $this->chatService->fetchMessages($user, $conversationId, $afterId),
        ]);
    }

    public function send(Request $request, int $conversationId): JsonResponse
    {
        if (!function_exists('is_chat_enabled') || !is_chat_enabled()) {
            return $this->fail('Fitur Chat Sekolah sedang dinonaktifkan oleh Administrator.', 403);
        }

        $user = $request->user();
        if (!$this->chatService->canAccessConversation($user, $conversationId)) {
            return $this->fail('Akses percakapan ditolak.', 403);
        }

        $v = $request->validate([
            'body' => 'nullable|string|max:4000',
            'reply_to_id' => 'nullable|integer|min:1',
            'attachment' => 'nullable|file|max:10240|mimes:jpg,jpeg,png,webp,gif,pdf,doc,docx,xls,xlsx,ppt,pptx,txt,zip',
        ]);

        $replyToId = (int) ($v['reply_to_id'] ?? 0);
        $msg = $this->chatService->sendMessage(
            $user,
            $conversationId,
            $v['body'] ?? null,
            $request->file('attachment'),
            $replyToId > 0 ? $replyToId : null
        );

        if (!$msg) {
            return $this->fail('Isi pesan atau pilih lampiran terlebih dahulu.', 422);
        }

        return $this->ok([
            'message' => $msg,
        ], 'Pesan terkirim.', [], 201);
    }
}

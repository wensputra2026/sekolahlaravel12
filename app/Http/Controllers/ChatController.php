<?php

namespace App\Http\Controllers;

use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function __construct(private readonly ChatService $chatService)
    {
    }

    public function index(Request $request)
    {
        if (!is_chat_enabled()) {
            $user = $request->user();
            $fallback = $user && $user->isAdmin()
                ? route('admin.utility.index', ['tab' => 'general'])
                : ($user && $user->isSiswa() ? url('/siswa/dashboard') : url('/gtk/dashboard'));
            return redirect($fallback)->with('error', 'Fitur Chat Sekolah sedang dinonaktifkan oleh Administrator.');
        }

        $user = $request->user();
        $this->chatService->touchPresence($user);

        $requestedUserId = (int) $request->query('u', 0);
        $requestedConvId = (int) $request->query('c', 0);
        if ($requestedUserId > 0 && $requestedUserId !== (int) $user->id && $requestedConvId === 0) {
            $directId = $this->chatService->getOrCreateDirectConversation($user, $requestedUserId);
            if ($directId) {
                $requestedConvId = $directId;
            }
        }

        $conversations = $this->chatService->listConversationsFor($user);
        $contacts = $this->chatService->allowedContactsFor($user, '', 50, 'all');
        $onlineUsers = $this->chatService->onlineContactsFor($user, 40);
        $scopeMeta = $this->chatService->contactScopeMeta($user);

        if ($requestedConvId > 0 && !$this->chatService->canAccessConversation($user, $requestedConvId)) {
            $requestedConvId = 0;
        }
        $activeConvId = $requestedConvId ?: ($conversations[0]['id'] ?? 0);
        $initialMessages = $activeConvId > 0
            ? $this->chatService->fetchMessages($user, $activeConvId)
            : [];

        return view('pages.chat.index', [
            'title' => 'Pesan & Chat Sekolah',
            'conversations' => $conversations,
            'contacts' => $contacts,
            'onlineUsers' => $onlineUsers,
            'scopeMeta' => $scopeMeta,
            'activeConvId' => $activeConvId,
            'initialMessages' => $initialMessages,
            'isMobileView' => is_native_mobile_app($request),
            'openedViaQuery' => $requestedConvId > 0 || $requestedUserId > 0,
        ]);
    }

    public function conversations(Request $request): JsonResponse
    {
        if (!is_chat_enabled()) {
            return response()->json(['disabled' => true, 'message' => 'Fitur Chat sedang dinonaktifkan oleh Administrator.'], 403);
        }
        $user = $request->user();
        $this->chatService->touchPresence($user);
        return response()->json([
            'conversations' => $this->chatService->listConversationsFor($user),
            'online_users' => $this->chatService->onlineContactsFor($user, 40),
        ], 200, ['Cache-Control' => 'no-store, no-cache, must-revalidate']);
    }

    public function contacts(Request $request): JsonResponse
    {
        if (!is_chat_enabled()) {
            return response()->json(['disabled' => true, 'message' => 'Fitur Chat sedang dinonaktifkan oleh Administrator.'], 403);
        }
        $q = trim((string) $request->query('q', ''));
        $scope = trim((string) $request->query('scope', 'all'));
        return response()->json([
            'contacts' => $this->chatService->allowedContactsFor($request->user(), $q, 50, $scope),
        ], 200, ['Cache-Control' => 'no-store, no-cache, must-revalidate']);
    }

    public function startDirect(Request $request): JsonResponse
    {
        if (!is_chat_enabled()) {
            return response()->json(['disabled' => true, 'message' => 'Fitur Chat sedang dinonaktifkan oleh Administrator.'], 403);
        }
        $v = $request->validate([
            'user_id' => 'required|integer|min:1',
        ]);

        if ((int) $v['user_id'] === (int) $request->user()->id) {
            return response()->json(['message' => 'Tidak dapat mengirim pesan ke akun sendiri.'], 422);
        }

        $convId = $this->chatService->getOrCreateDirectConversation($request->user(), (int) $v['user_id']);
        if (!$convId) {
            return response()->json(['message' => 'Anda tidak memiliki izin memulai percakapan dengan pengguna tersebut.'], 403);
        }

        return response()->json([
            'conversation_id' => $convId,
            'conversations' => $this->chatService->listConversationsFor($request->user()),
            'messages' => $this->chatService->fetchMessages($request->user(), $convId),
        ]);
    }

    public function messages(Request $request, int $conversationId): JsonResponse
    {
        if (!is_chat_enabled()) {
            return response()->json(['disabled' => true, 'message' => 'Fitur Chat sedang dinonaktifkan oleh Administrator.'], 403);
        }
        if (!$this->chatService->canAccessConversation($request->user(), $conversationId)) {
            return response()->json(['message' => 'Akses percakapan ditolak.'], 403);
        }

        $this->chatService->touchPresence($request->user());
        $afterId = max(0, (int) $request->query('after_id', 0));
        return response()->json([
            'messages' => $this->chatService->fetchMessages($request->user(), $conversationId, $afterId),
        ], 200, ['Cache-Control' => 'no-store, no-cache, must-revalidate']);
    }

    public function send(Request $request, int $conversationId): JsonResponse
    {
        if (!is_chat_enabled()) {
            return response()->json(['disabled' => true, 'message' => 'Fitur Chat sedang dinonaktifkan oleh Administrator.'], 403);
        }
        if (!$this->chatService->canAccessConversation($request->user(), $conversationId)) {
            return response()->json(['message' => 'Akses percakapan ditolak.'], 403);
        }

        $request->validate([
            'body' => 'nullable|string|max:4000',
            'reply_to_id' => 'nullable|integer|min:1',
            'attachment' => 'nullable|file|max:5120|mimes:jpg,jpeg,png,webp,gif,pdf,doc,docx,xls,xlsx',
        ], [
            'attachment.max' => 'Ukuran lampiran maksimal 5 MB.',
            'attachment.mimes' => 'Format lampiran harus berupa gambar (JPG/PNG/WebP/GIF) atau dokumen (PDF/DOC/XLS).',
        ]);

        $replyToId = (int) $request->input('reply_to_id', 0);
        $msg = $this->chatService->sendMessage(
            $request->user(),
            $conversationId,
            $request->input('body'),
            $request->file('attachment'),
            $replyToId > 0 ? $replyToId : null
        );

        if (!$msg) {
            return response()->json(['message' => 'Isi pesan atau pilih lampiran terlebih dahulu.'], 422);
        }

        return response()->json([
            'message' => $msg,
            'conversations' => $this->chatService->listConversationsFor($request->user()),
        ]);
    }
}

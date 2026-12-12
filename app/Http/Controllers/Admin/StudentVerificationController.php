<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StudentVerification;
use App\Notifications\StudentVerificationStatusNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class StudentVerificationController extends Controller
{
    /**
     * Danh sách hồ sơ xác minh Học sinh - Sinh viên (D&D Student).
     */
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', 'all');
        $method = (string) $request->query('method', 'all');
        $search = trim((string) $request->query('search', ''));

        $query = StudentVerification::query()
            ->with(['user:id,name,email,phone', 'reviewer:id,name']);

        if (in_array($status, [
            StudentVerification::STATUS_PENDING,
            StudentVerification::STATUS_APPROVED,
            StudentVerification::STATUS_REJECTED,
        ], true)) {
            $query->where('status', $status);
        }

        if (in_array($method, [
            StudentVerification::METHOD_EDU_EMAIL,
            StudentVerification::METHOD_ID_CARD,
        ], true)) {
            $query->where('verification_method', $method);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('school_name', 'like', "%{$search}%")
                    ->orWhere('student_code', 'like', "%{$search}%")
                    ->orWhere('edu_email', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search): void {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        $verifications = $query
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 WHEN status = 'approved' THEN 1 ELSE 2 END ASC")
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'pending' => StudentVerification::where('status', StudentVerification::STATUS_PENDING)->count(),
            'approved' => StudentVerification::currentlyActive()->count(),
            'rejected' => StudentVerification::where('status', StudentVerification::STATUS_REJECTED)->count(),
            'total' => StudentVerification::count(),
        ];

        return view('admin.student-verifications.index', [
            'title' => 'Duyệt xác minh HSSV (D&D Student)',
            'verifications' => $verifications,
            'stats' => $stats,
            'statusFilter' => $status,
            'methodFilter' => $method,
            'search' => $search,
        ]);
    }

    /**
     * Phê duyệt hồ sơ HSSV (hiệu lực 12 tháng) và thông báo cho khách hàng.
     */
    public function approve(Request $request, StudentVerification $verification): RedirectResponse
    {
        $verification->update([
            'status' => StudentVerification::STATUS_APPROVED,
            'reviewed_by' => $request->user()?->id,
            'verified_at' => now(),
            'expires_at' => now()->addYear(),
            'rejection_reason' => null,
            'otp_code_hash' => null,
            'otp_expires_at' => null,
        ]);

        if ($verification->user) {
            $verification->user->notify(new StudentVerificationStatusNotification(
                verification: $verification,
                headline: 'Xác minh D&D Student (HSSV) thành công!',
                body: "Hồ sơ HSSV trường {$verification->school_name} của bạn đã được phê duyệt. Kho Voucher ưu đãi HSSV đã mở khóa và có hiệu lực đến {$verification->expires_at->format('d/m/Y')}."
            ));
        }

        return redirect()->route('admin.student-verifications.index')
            ->with('success', "Đã phê duyệt hồ sơ HSSV cho tài khoản [{$verification->user?->name}]!");
    }

    /**
     * Từ chối hồ sơ HSSV kèm lý do cụ thể và thông báo cho khách hàng.
     */
    public function reject(Request $request, StudentVerification $verification): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:255'],
        ], [
            'rejection_reason.required' => 'Vui lòng nhập lý do từ chối để học sinh/sinh viên biết và bổ sung lại.',
        ]);

        $reason = trim((string) $validated['rejection_reason']);

        $verification->update([
            'status' => StudentVerification::STATUS_REJECTED,
            'reviewed_by' => $request->user()?->id,
            'rejection_reason' => $reason,
            'verified_at' => null,
            'expires_at' => null,
        ]);

        if ($verification->user) {
            $verification->user->notify(new StudentVerificationStatusNotification(
                verification: $verification,
                headline: 'Hồ sơ xác minh HSSV cần bổ sung lại',
                body: "Hồ sơ HSSV trường {$verification->school_name} chưa được duyệt. Lý do: {$reason}. Bạn có thể tải lại ảnh rõ nét hơn hoặc xác minh qua email .edu.vn."
            ));
        }

        return redirect()->route('admin.student-verifications.index')
            ->with('success', "Đã từ chối hồ sơ HSSV của [{$verification->user?->name}].");
    }

    /**
     * Xóa hồ sơ xác minh HSSV (đồng thời dọn ảnh thẻ đã tải lên nếu có).
     */
    public function destroy(StudentVerification $verification): RedirectResponse
    {
        $studentName = $verification->user?->name ?? 'Khách hàng';

        if ($verification->card_image_path && Storage::disk('public')->exists($verification->card_image_path)) {
            Storage::disk('public')->delete($verification->card_image_path);
        }

        $verification->delete();

        return redirect()->route('admin.student-verifications.index')
            ->with('success', "Đã xóa hồ sơ xác minh HSSV của [{$studentName}].");
    }
}

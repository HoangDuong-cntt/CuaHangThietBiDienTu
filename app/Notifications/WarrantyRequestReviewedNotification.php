<?php

namespace App\Notifications;

use App\Models\ServiceRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class WarrantyRequestReviewedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public ServiceRequest $warrantyClaim,
        public ?string $progressNote = null,
    ) {}

    /**
     * Lưu thông báo vào bảng notifications để hiển thị trực tiếp cho người dùng.
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $approved = $this->warrantyClaim->warranty_approval_status === 'approved';
        $status = (string) $this->warrantyClaim->status;
        $code = $this->warrantyClaim->ticket_code;
        $device = $this->warrantyClaim->device_name;
        $note = trim((string) $this->progressNote);

        $pendingReview = $this->warrantyClaim->warranty_approval_status === 'pending';

        if ($pendingReview && $status === 'accepted') {
            $title = "Phiếu bảo hành {$code} đã được tiếp nhận";
            $message = "Cửa hàng đã tiếp nhận yêu cầu bảo hành cho thiết bị {$device} và đang kiểm tra điều kiện bảo hành.";
        } elseif ($approved && $status === 'in_warranty' && $note === '') {
            $title = "Phiếu bảo hành {$code} đã được duyệt";
            $message = "Yêu cầu bảo hành cho thiết bị {$device} đã được chấp nhận và thiết bị đang trong tiến trình bảo hành.";
        } elseif ($approved && $status === 'in_warranty') {
            $title = "Thiết bị phiếu {$code} đang trong tiến trình bảo hành";
            $message = $note !== ''
                ? "Thiết bị {$device}: {$note}"
                : "Thiết bị {$device} của bạn đang trong tiến trình kiểm tra và xử lý bảo hành.";
        } elseif ($approved && $status === 'completed') {
            $title = "Thiết bị phiếu {$code} đã bảo hành hoàn tất";
            $message = $note !== ''
                ? "Thiết bị {$device}: {$note}"
                : "Thiết bị {$device} đã hoàn tất bảo hành. Vui lòng xem chi tiết phiếu để nhận lại thiết bị.";
        } elseif ($approved) {
            $title = "Phiếu bảo hành {$code} đã được duyệt";
            $message = "Yêu cầu bảo hành cho thiết bị {$device} đã được chấp nhận. Vui lòng theo dõi hướng dẫn tiếp nhận tại trang chi tiết phiếu.";
        } else {
            $reason = trim((string) $this->warrantyClaim->rejection_reason);
            $title = "Phiếu bảo hành {$code} bị từ chối";
            $message = $reason !== ''
                ? "Yêu cầu bảo hành cho thiết bị {$device} không được duyệt. Lý do: {$reason}"
                : "Yêu cầu bảo hành cho thiết bị {$device} không được duyệt.";
        }

        return [
            'type' => 'warranty_claim',
            'service_request_id' => $this->warrantyClaim->id,
            'ticket_code' => $code,
            'approval_status' => $this->warrantyClaim->warranty_approval_status,
            'status' => $status,
            'title' => $title,
            'message' => $message,
            'url' => route('warranty-claims.show', $code),
        ];
    }
}

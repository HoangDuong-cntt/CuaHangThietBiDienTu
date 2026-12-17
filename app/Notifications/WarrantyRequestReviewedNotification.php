<?php

namespace App\Notifications;

use App\Models\ServiceRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class WarrantyRequestReviewedNotification extends Notification
{
    use Queueable;

    public function __construct(public ServiceRequest $warrantyClaim) {}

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
        $code = $this->warrantyClaim->ticket_code;
        $device = $this->warrantyClaim->device_name;

        if ($approved) {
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
            'title' => $title,
            'message' => $message,
            'url' => route('warranty-claims.show', $code),
        ];
    }
}

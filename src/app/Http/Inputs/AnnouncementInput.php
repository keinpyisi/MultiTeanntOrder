<?php

namespace App\Http\Inputs;

use App\Http\Inputs\System\BaseInput;

class AnnouncementInput extends BaseInput
{
    public ?string $title = null;

    public ?string $content = null;

    public ?string $start_date = null;

    public ?string $end_date = null;

    public ?string $importance = 'normal';

    public ?bool $is_published = null;

    public mixed $announcement_id = null;

    public mixed $product_main_category_id = null;

    /** When true (announcement master list), do not scope by user PMC or date window — see AnnouncementRepository::index */
    public mixed $master = null;

    public mixed $only_standalone = null;

    public ?string $target_type = null; // 'everyone', 'store_group', 'user'

    public ?array $store_group_ids = [];

    public ?array $user_ids = [];

    public ?array $announcement_ids = [];

    public ?bool $send_notification = false;

    public ?array $deleted_attachment_paths = [];

    /** @var array|null Uploaded files (handled via request() in repository, not serialized) */
    public ?array $files = [];

    public static function fromArray(array $data): static
    {
        /** @var static $input */
        $input = parent::fromArray($data);
        $input->title = $data['title'] ?? null;
        $input->content = $data['content'] ?? null;
        $input->start_date = $data['start_date'] ?? null;
        $input->end_date = $data['end_date'] ?? null;
        $input->importance = $data['importance'] ?? 'normal';
        $input->is_published = isset($data['is_published']) ? (bool) $data['is_published'] : null;
        $input->announcement_id = $data['announcement_id'] ?? ($data['announcement_ids'] ?? null);
        $input->announcement_ids = $data['announcement_ids'] ?? [];
        $input->target_type = $data['target_type'] ?? null;
        $input->store_group_ids = $data['store_group_ids'] ?? [];
        $input->user_ids = $data['user_ids'] ?? [];
        $input->send_notification = isset($data['send_notification']) ? (bool) $data['send_notification'] : false;
        $input->product_main_category_id = $data['product_main_category_id'] ?? null;
        $input->master = $data['master'] ?? null;
        $input->only_standalone = $data['only_standalone'] ?? null;
        $input->deleted_attachment_paths = $data['deleted_attachment_paths'] ?? [];

        return $input;
    }
}

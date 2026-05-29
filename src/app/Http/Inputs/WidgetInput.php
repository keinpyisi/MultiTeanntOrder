<?php

namespace App\Http\Inputs;

use App\Http\Inputs\System\BaseInput;
use Illuminate\Http\Request;

class WidgetInput extends BaseInput
{
    public mixed $widget_name = null;

    public ?string $widget_type = null;

    public ?int $del_flag = null;

    public mixed $metrics = null;

    public mixed $duration = null;

    public mixed $range = null;

    /** @var int|string|null main_category_id for widget/main-category-usage API */
    public mixed $main_category_id = null;

    /** @var int|string|null optional store_id for widget/main-category-usage API */
    public mixed $store_id = null;

    public static function fromRequest(Request $request): static
    {
        /** @var static $input */
        $input = parent::fromRequest($request);
        $input->widget_name = $request->input('widget_name');
        $input->del_flag = $request->input('del_flag');
        // Home //Order List etc..
        $input->widget_type = $request->input('widget_type');

        $input->metrics = $request->input('metrics');
        $input->duration = $request->input('duration');
        $input->range = $request->input('range');

        $input->main_category_id = $request->input('main_category_id');
        $input->store_id = $request->input('store_id');

        return $input;
    }
}

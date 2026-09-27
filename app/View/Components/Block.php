<?php

namespace App\View\Components;

use App\Models\Block as BlockModel;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Block extends Component
{
    public ?string $content;

    public function __construct(string $name)
    {
        $block = BlockModel::findByName($name);
        $this->content = $block?->content;
    }

    public function render(): View
    {
        return view('components.block');
    }
}

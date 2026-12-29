<?php

namespace App\View\Components;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class OverflowMenu extends Component
{
    public function __construct(
        public string $buttonClass = 'btn btn-sm btn-light btn-icon',
    ) {}

    public function render(): View|Closure|string
    {
        return view('components.overflow-menu');
    }
}

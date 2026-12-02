<?php
namespace App\View\Components;

use App\Support\Icons;
use Illuminate\View\Component;

class Icon extends Component
{
    public function __construct(public string $name, public string $class = 'size-5', public ?string $label = null) {}

    public function render(): string
    {
        return Icons::svg($this->name, $this->class, $this->label);
    }
}

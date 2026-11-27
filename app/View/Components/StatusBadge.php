<?php

namespace App\View\Components;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class StatusBadge extends Component
{
    public string $variant;

    public string $displayLabel;

    public function __construct(
        public string $status,
        public ?string $label = null,
    ) {
        $normalized = strtolower(trim($status));

        $this->variant = match (true) {
            str_contains($normalized, 'aktif') => 'aktif',
            str_contains($normalized, 'lulus') => 'lulus',
            str_contains($normalized, 'keluar'), str_contains($normalized, 'berhenti'), str_contains($normalized, 'putus') => 'berhenti',
            str_contains($normalized, 'cuti') => 'cuti',
            default => 'netral',
        };

        $this->displayLabel = $label ?? $status;
    }

    public function render(): View|Closure|string
    {
        return view('components.status-badge');
    }
}

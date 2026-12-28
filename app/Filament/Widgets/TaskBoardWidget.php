<?php

namespace App\Filament\Widgets;

// File: app/Filament/Widgets/TaskBoardWidget.php  (FILE BARU — UI-01)
// Kartu "Perlu Dikerjakan" di Dashboard, dengan filter Semua / Mendesak / Minggu Ini.

use App\Services\TaskBoard;
use Filament\Widgets\Widget;

class TaskBoardWidget extends Widget
{
    protected string $view = 'filament.widgets.task-board';

    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    /** all | danger | warning */
    public string $filter = 'all';

    public bool $showAll = false;

    public const LIMIT = 6;

    public function setFilter(string $filter): void
    {
        $this->filter = in_array($filter, ['all', 'danger', 'warning'], true) ? $filter : 'all';
        $this->showAll = false;
    }

    public function toggleShowAll(): void
    {
        $this->showAll = ! $this->showAll;
    }

    protected function getViewData(): array
    {
        $board = app(TaskBoard::class)->all();

        $filtered = $this->filter === 'all' ? $board : $board->where('level', $this->filter)->values();

        return [
            'items' => $this->showAll ? $filtered : $filtered->take(self::LIMIT),
            'total' => $filtered->count(),
            'counts' => [
                'all' => $board->count(),
                'danger' => $board->where('level', 'danger')->count(),
                'warning' => $board->where('level', 'warning')->count(),
            ],
        ];
    }
}

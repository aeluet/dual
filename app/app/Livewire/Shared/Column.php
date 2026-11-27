<?php

namespace App\Livewire\Shared;

use Closure;
use Illuminate\Database\Eloquent\Model;

/**
 * DataTable column definition. Built in columns() on every render (never a public prop).
 */
final class Column
{
    public ?string $sortColumn = null;

    /** Receives the row model, returns the (escaped) cell text. */
    public ?Closure $value = null;

    public ?string $view = null;

    /** Receives the row model, returns the view data array. */
    public ?Closure $viewData = null;

    public bool $isRowHeader = false;

    public ?string $lang = null;

    private function __construct(public readonly string $key, public readonly string $label) {}

    public static function make(string $key, string $label): self
    {
        return new self($key, $label);
    }

    /** Allow sorting by this column; $dbColumn is the whitelisted SQL column (SEC-13). */
    public function sortable(?string $dbColumn = null): self
    {
        $this->sortColumn = $dbColumn ?? $this->key;

        return $this;
    }

    /** @param  Closure  $value  fn (Model $row): mixed — escaped text for the cell */
    public function value(Closure $value): self
    {
        $this->value = $value;

        return $this;
    }

    /**
     * Render the cell with a Blade view, e.g. ->view('components.status-chip', fn ($row) => ['status' => $row->status]).
     *
     * @param  Closure  $data  fn (Model $row): array<string, mixed>
     */
    public function view(string $view, Closure $data): self
    {
        $this->view = $view;
        $this->viewData = $data;

        return $this;
    }

    /** First column as <th scope="row">. */
    public function rowHeader(): self
    {
        $this->isRowHeader = true;

        return $this;
    }

    /** Mark the cell content language (e.g. 'eu' for catalogue texts, UX-12). */
    public function lang(string $lang): self
    {
        $this->lang = $lang;

        return $this;
    }

    public function display(Model $row): string
    {
        if ($this->value !== null) {
            return (string) ($this->value)($row);
        }

        return (string) data_get($row, $this->key);
    }
}

<?php

namespace App\Support\Navigation;

final readonly class NavItem
{
    public function __construct(
        public string $key,
        public string $url,
        public string $label,
        public string $icon,
        public bool $active,
    ) {}
}

<?php

namespace App\Enums;

enum BookingType: string
{
    case AsIs = 'as_is';
    case Custom = 'custom';
    case BuildYourOwn = 'build_your_own';

    public function label(): string
    {
        return match ($this) {
            self::AsIs => 'Book as Is',
            self::Custom => 'Customize Package',
            self::BuildYourOwn => 'Build Your Own',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::AsIs => 'As Is',
            self::Custom => 'Custom',
            self::BuildYourOwn => 'Build Your Own',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::AsIs => 'Book a curated package exactly as offered.',
            self::Custom => 'Start with a package and add extra services.',
            self::BuildYourOwn => 'Pick only the services you need.',
        };
    }
}

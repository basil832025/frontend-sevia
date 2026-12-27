<?php

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Tabs;
use Filament\Forms\Components\Tabs\Tab;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

return function (array $locales, string $defaultLocale): array {
    $photo = static fn (string $key, string $label): FileUpload => FileUpload::make("content.images.{$key}")
        ->label($label)
        ->image()
        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/avif'])
        ->disk('public')
        ->directory('uploads/home-discovery')
        ->visibility('public');

    return [
        Section::make('Discovery на головній')
            ->description('Для головної сторінки вкажіть slug home-discovery і статус «Опубліковано». Якщо фото для телефону немає, використовується основне.')
            ->columns(2)
            ->schema([
                $photo('main', 'Основне фото'),
                $photo('mobile', 'Окреме фото для телефону'),
            ]),
        Tabs::make('Тексти Discovery')
            ->tabs(array_map(
                fn (string $locale): Tab => Tab::make(strtoupper($locale))->schema([
                    TextInput::make("content.eyebrow.{$locale}")->label('Напис над заголовком'),
                    TextInput::make("content.title_line_1.{$locale}")->label('Заголовок'),
                    TextInput::make("content.title_line_2.{$locale}")->label('Кольоровий рядок заголовка')
                        ->helperText('Відсоток у тексті не змінює знижку в кошику.'),
                    Textarea::make("content.description.{$locale}")->label('Опис')->rows(3),
                    TextInput::make("content.cta.{$locale}")->label('Кнопка вибору ароматів'),
                    TextInput::make("content.how_it_works.{$locale}")->label('Посилання на інструкцію'),
                    TextInput::make("content.image_alt.{$locale}")->label('Опис фото'),
                ]),
                $locales
            )),
    ];
};

<?php

namespace App\Orchid\Layouts\Common;

use Orchid\Screen\Fields\Cropper;
use Orchid\Screen\Fields\TextArea;
use Orchid\Screen\Layouts\Rows;

/**
 * Переиспользуемый слой для вкладки "Анонс"
 */
class PreviewTabLayout extends Rows
{
    /**
     * @var string Префикс для имён полей
     */
    protected string $prefix;

    /**
     * @var int Ширина изображения превью
     */
    protected int $imageWidth;

    /**
     * @var int Высота изображения превью
     */
    protected int $imageHeight;

    public function __construct(
        string $prefix = 'entity',
        int $imageWidth = 800,
        int $imageHeight = 600
    ) {
        $this->prefix = $prefix;
        $this->imageWidth = $imageWidth;
        $this->imageHeight = $imageHeight;
    }

    /**
     * Используемые виды полей.
     */
    protected function fields(): array
    {
        return [
            \Orchid\Screen\Fields\Input::make("{$this->prefix}.preview_alt")->title('Описание изображения (ALT)')->maxlength(255),
            Cropper::make("{$this->prefix}.preview_id")
                ->title('Изображение для анонса')
                ->width($this->imageWidth)
                ->height($this->imageHeight)
                ->targetId()
                ->help("Рекомендуемый размер: {$this->imageWidth}x{$this->imageHeight}px."),

            TextArea::make("{$this->prefix}.excerpt")
                ->title($this->prefix === 'faq' ? 'Ответ на вопрос' : 'Краткое описание (анонс)')
                ->rows(5)
                ->maxlength(65535)
                ->placeholder('Введите краткое описание для превью и списков')
                ->help($this->prefix === 'faq'
                    ? 'Обычный текст, переносы строк сохраняются. Допустимы теги p, strong, em, списки и ссылки, остальная разметка удаляется.'
                    : 'Используется в списках и карточках.'),
        ];
    }
}

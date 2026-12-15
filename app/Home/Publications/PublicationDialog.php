<?php

declare(strict_types=1);

namespace App\Home\Publications;

use App\Html;

/**
 * The modals that show publications without leaving the page (opened by
 * assets/js/Components/publicationDialogs.js): one per publication listed,
 * which the link to its reader page opens instead, and the announcement of
 * the urgent ones after logging in, one at a time. The publication's HTML
 * is already safe (rendered from Markdown with raw HTML stripped); every
 * other value is escaped.
 */
final class PublicationDialog
{
    /** The megaphone that marks publications, in the band and on the cards without a cover. */
    public const string ICON = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.34 15.84c-.688-.06-1.386-.09-2.09-.09H7.5a4.5 4.5 0 1 1 0-9h.75c.704 0 1.402-.03 2.09-.09m0 9.18c.253.962.584 1.892.985 2.783.247.55.06 1.21-.463 1.511l-.657.38c-.551.318-1.26.117-1.527-.461a20.845 20.845 0 0 1-1.44-4.282m3.102.069a18.03 18.03 0 0 1-.59-4.59c0-1.586.205-3.124.59-4.59m0 9.18a23.848 23.848 0 0 1 8.835 2.535M10.34 6.66a23.847 23.847 0 0 0 8.835-2.535m0 0A23.74 23.74 0 0 0 18.795 3m.38 1.125a23.91 23.91 0 0 1 1.014 5.395m-1.014 8.855c-.118.38-.245.754-.38 1.125m.38-1.125a23.91 23.91 0 0 0 1.014-5.395m0-3.46c.495.413.811 1.035.811 1.73 0 .695-.316 1.317-.811 1.73m0-3.46a24.347 24.347 0 0 1 0 3.46" /></svg>';

    /** The id of a publication's modal, which its link names in data-publication-dialog. */
    public static function id(Publication $publication): string
    {
        return 'publication-'.$publication->source->value.'-'.$publication->id;
    }

    /** The attributes that make a link to the reader page open the modal instead. */
    public static function linkAttributes(Publication $publication): string
    {
        return ' data-publication-dialog="'.Html::escape(self::id($publication)).'"';
    }

    /** A publication's modal. */
    public static function dialog(Publication $publication): string
    {
        $id = self::id($publication);

        return '<dialog class="publication-dialog is-'.Html::escape($publication->importance->value).'" id="'.Html::escape($id).'" aria-labelledby="'.Html::escape($id).'-title">'
            .self::band(self::bandLabel($publication))
            .'<div class="publication-dialog-scroll">'.self::article($publication, $id.'-title').'</div>'
            .'<footer class="publication-dialog-footer">'
            .self::linkButton($publication)
            .'<form method="dialog"><button type="submit" class="btn btn-primary" autofocus>Cerrar</button></form>'
            .'</footer>'
            .'</dialog>';
    }

    /**
     * The urgent publications' announcement: one at a time, with
     * Anterior / Siguiente when there are several and "Entendido" to close.
     * "Entendido" posts the keys of the ones seen to $acknowledgeUrl, so
     * they are not announced to the user again; closing it otherwise
     * (×, Esc) leaves them for the next session.
     *
     * @param  list<Publication>  $publications
     */
    public static function announcement(array $publications, string $acknowledgeUrl = ''): string
    {
        if ($publications === []) {
            return '';
        }

        $total = count($publications);
        $slides = '';
        foreach ($publications as $index => $publication) {
            $slides .= '<section class="publication-dialog-scroll" data-slide'.($index === 0 ? '' : ' hidden').' data-publication-key="'.Html::escape($publication->key()).'">'
                .self::article($publication, 'publication-announcement-title-'.$index)
                .self::linkButton($publication, inline: true)
                .'</section>';
        }

        $pager = $total === 1 ? '' : '<button type="button" class="btn btn-secondary" data-slide-previous disabled>Anterior</button>'
            .'<span class="publication-dialog-pager" data-slide-position>1 de '.$total.'</span>'
            .'<button type="button" class="btn btn-secondary" data-slide-next>Siguiente</button>';

        return '<dialog class="publication-dialog is-urgent" id="publication-announcement" aria-labelledby="publication-announcement-title-0" data-announcement'
            .($acknowledgeUrl === '' ? '' : ' data-acknowledge-url="'.Html::escape($acknowledgeUrl).'"').'>'
            .self::band($total === 1 ? 'Anuncio importante' : $total.' anuncios importantes')
            .$slides
            .'<footer class="publication-dialog-footer">'.$pager
            .'<form method="dialog"><button type="submit" class="btn btn-primary" value="acknowledged" autofocus>Entendido</button></form>'
            .'</footer>'
            .'</dialog>';
    }

    private static function bandLabel(Publication $publication): string
    {
        return match ($publication->importance) {
            Importance::Urgent => 'Anuncio urgente',
            Importance::Important => 'Publicación importante',
            Importance::Normal => 'Publicación',
        };
    }

    private static function band(string $label): string
    {
        return '<header class="publication-dialog-band">'
            .self::ICON
            .'<span>'.Html::escape($label).'</span>'
            .'<form method="dialog"><button type="submit" class="publication-dialog-close" aria-label="Cerrar">×</button></form>'
            .'</header>';
    }

    private static function article(Publication $publication, string $titleId): string
    {
        $date = date_create($publication->date);

        return ($publication->imageUrl === null ? '' : '<img class="publication-dialog-cover" src="'.Html::escape($publication->imageUrl).'" alt="">')
            .'<div class="publication-dialog-body">'
            .'<p class="publication-meta">'
            .'<span>'.Html::escape($date === false ? $publication->date : $date->format('d/m/Y')).'</span>'
            .($publication->source === PublicationSource::General ? '<span class="publication-source">General · Ideal 10</span>' : '<span class="publication-source">De la entidad</span>')
            .($publication->importance->standsOut() ? '<span class="publication-importance is-'.Html::escape($publication->importance->value).'">'.Html::escape($publication->importance->label()).'</span>' : '')
            .'</p>'
            .'<h2 class="publication-dialog-title" id="'.Html::escape($titleId).'">'.Html::escape($publication->title).'</h2>'
            .'<div class="help-article">'.$publication->html.'</div>'
            .'</div>';
    }

    private static function linkButton(Publication $publication, bool $inline = false): string
    {
        if ($publication->link === null) {
            return '';
        }

        $button = '<a class="btn btn-secondary" href="'.Html::escape($publication->link).'" target="_blank" rel="noopener noreferrer">Abrir enlace</a>';

        return $inline ? '<p class="publication-dialog-link">'.$button.'</p>' : $button;
    }
}

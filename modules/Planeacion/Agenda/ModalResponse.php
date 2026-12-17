<?php

declare(strict_types=1);

namespace Modules\Planeacion\Agenda;

/**
 * Responses of the agenda modals, which plan-agenda.php and the legacy
 * search pages open in an iframe.
 */
final class ModalResponse
{
    /**
     * A script that reloads the page that opened the modal (resubmitting its
     * `form2` to keep the selected date and filters), which also closes it.
     */
    public static function closeAndReloadOpener(): string
    {
        return '<script>
            try {
                if (parent.document.form2) { parent.document.form2.submit(); } else { parent.location.reload(); }
            } catch (e) { parent.location.reload(); }
        </script>';
    }
}

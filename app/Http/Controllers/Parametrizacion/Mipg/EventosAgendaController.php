<?php

namespace App\Http\Controllers\Parametrizacion\Mipg;

use App\Database;
use Modules\Mipg\EventosAgenda\TipoEventoForm;
use Modules\Mipg\EventosAgenda\TipoEventoRecorder;
use Modules\Mipg\EventosAgenda\TipoEventoRepository;

/**
 * Parametrización › MIPG › Eventos Agenda: the types of event the agenda
 * offers. Replaces plan-eventosbuscar.php, which was deleted; the pages it
 * opened to create and edit (plan-eventos.php, plan-eventoseditar.php) no
 * longer existed.
 */
class EventosAgendaController extends ParametroMipgController
{
    protected const string OPTION = 'parametrizacion/mipg/eventos-agenda/buscar';

    protected const string LEGACY_OPTION = 'plan-eventosbuscar';

    protected const string TITLE = 'Eventos Agenda';

    protected const string NAME = 'eventos_agenda';

    protected const array COLUMNS = ['Nombre' => 'name', 'Descripción' => 'description'];

    protected function all(): array
    {
        return $this->repository()->all();
    }

    protected function find(string $code): ?array
    {
        return $this->repository()->find($code);
    }

    protected function save(?string $code): string
    {
        $form = TipoEventoForm::fromInput($_POST);
        if ($code === null) {
            return $this->recorder()->create($form, $this->audit());
        }
        $this->recorder()->update($code, $form, $this->audit());

        return $code;
    }

    protected function changeStatus(string $code, bool $active): void
    {
        $this->recorder()->changeStatus($code, $active, $this->audit());
    }

    private function repository(): TipoEventoRepository
    {
        return new TipoEventoRepository(Database::connection());
    }

    private function recorder(): TipoEventoRecorder
    {
        return new TipoEventoRecorder(Database::mysqli());
    }
}

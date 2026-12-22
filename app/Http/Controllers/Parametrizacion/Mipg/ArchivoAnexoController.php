<?php

namespace App\Http\Controllers\Parametrizacion\Mipg;

use App\Database;
use Modules\Mipg\ArchivoAnexo\AnexoRecorder;
use Modules\Mipg\ArchivoAnexo\AnexoRepository;

/**
 * Parametrización › MIPG › Archivo Anexo. Replaces meci-buscaanexos.php,
 * meci-anexos.php and meci-editaanexos.php, which were deleted.
 */
class ArchivoAnexoController extends ParametroMipgController
{
    protected const string OPTION = 'parametrizacion/mipg/archivo-anexo/buscar';

    protected const string LEGACY_OPTION = 'meci-buscaanexos';

    protected const string TITLE = 'Archivo Anexo';

    protected const string NAME = 'archivo_anexo';

    protected const array COLUMNS = ['Nombre' => 'name'];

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
        $isActive = $this->text('activo') === '1';
        if ($code === null) {
            return $this->recorder()->create($this->text('nombre'), $isActive, $this->audit());
        }
        $this->recorder()->update($code, $this->text('nombre'), $isActive, $this->audit());

        return $code;
    }

    protected function changeStatus(string $code, bool $active): void
    {
        $this->recorder()->changeStatus($code, $active, $this->audit());
    }

    private function repository(): AnexoRepository
    {
        return new AnexoRepository(Database::connection());
    }

    private function recorder(): AnexoRecorder
    {
        return new AnexoRecorder(Database::mysqli());
    }
}

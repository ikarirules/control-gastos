<?php

/**
 * Gráfico de barras: en qué categorías se fue la plata, de mayor a menor.
 *
 * @var yii\web\View $this
 * @var array $categorias Movimiento::egresosPorCategoria()
 * @var string|null $mes 'Y-m' para que cada categoría enlace a sus movimientos (null = sin enlace)
 */

use common\models\Movimiento;
use yii\bootstrap5\Html;

$mes = $mes ?? null;
$maximo = max(array_merge([0.01], array_column($categorias, 'total')));
?>
<?php if (!$categorias): ?>
    <div class="card-body text-muted">No hay egresos en este período.</div>
<?php else: ?>
<ul class="list-group list-group-flush grafico-categorias">
    <?php foreach ($categorias as $c): ?>
        <li class="list-group-item">
            <div class="d-flex justify-content-between gap-2 mb-1">
                <span class="text-break">
                    <?= $mes === null
                        ? Html::encode($c['nombre'])
                        : Html::a(Html::encode($c['nombre']), [
                            '/movimiento/index',
                            'mes' => $mes,
                            'tipo' => Movimiento::TIPO_EGRESO,
                            'categoria_id' => $c['id'],
                        ], ['class' => 'link-body-emphasis', 'title' => 'Ver los movimientos de esta categoría']) ?>
                    <span class="small text-muted text-nowrap">· <?= $c['cantidad'] ?> movimiento<?= $c['cantidad'] === 1 ? '' : 's' ?></span>
                </span>
                <span class="text-nowrap">
                    <span class="fw-semibold"><?= Movimiento::formatoMonto($c['total']) ?></span>
                    <span class="small text-muted">· <?= number_format($c['porcentaje'], 1, ',', '.') ?>%</span>
                </span>
            </div>
            <div class="barra" style="width: <?= round($c['total'] / $maximo * 100, 2) ?>%" aria-hidden="true"></div>
        </li>
    <?php endforeach; ?>
</ul>
<?php endif; ?>

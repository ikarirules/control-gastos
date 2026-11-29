<?php

/** @var yii\web\View $this */
/** @var common\models\Movimiento $model */
/** @var array $categorias */
/** @var array $mediosPago */
/** @var array $pagos "<grupo>|Y-m" => ['label', 'categoria_id', 'monto', 'medio_pago_id', 'motivo'] */

use common\models\Movimiento;
use common\models\Prestamo;
use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;
use yii\helpers\ArrayHelper;
use yii\helpers\Json;

$pagos = $pagos ?? [];

?>
<div class="movimiento-form card shadow-sm" style="max-width: 560px;">
    <div class="card-body p-4">
        <?php $form = ActiveForm::begin(['id' => 'movimiento-form']); ?>

        <div class="mb-3">
            <label class="form-label d-block"><?= $model->getAttributeLabel('tipo') ?></label>
            <div class="btn-group w-100" role="group">
                <?= Html::radio('Movimiento[tipo]', $model->tipo === Movimiento::TIPO_INGRESO, [
                    'value' => Movimiento::TIPO_INGRESO, 'id' => 'tipo-ingreso', 'class' => 'btn-check',
                ]) ?>
                <label class="btn btn-outline-success" for="tipo-ingreso">&#8593; Ingreso (entra plata)</label>

                <?= Html::radio('Movimiento[tipo]', $model->tipo === Movimiento::TIPO_EGRESO, [
                    'value' => Movimiento::TIPO_EGRESO, 'id' => 'tipo-egreso', 'class' => 'btn-check',
                ]) ?>
                <label class="btn btn-outline-danger" for="tipo-egreso">&#8595; Egreso (sale plata)</label>
            </div>
            <?= Html::error($model, 'tipo', ['class' => 'text-danger small mt-1']) ?>
        </div>

        <?= $form->field($model, 'monto')->input('number', [
            'step' => '0.01', 'min' => '0.01', 'placeholder' => '0', 'autofocus' => true,
        ]) ?>

        <?= $form->field($model, 'motivo')->textInput([
            'maxlength' => true, 'placeholder' => 'Ej: Supermercado, sueldo, arriendo...',
        ]) ?>

        <?= $form->field($model, 'categoria_id')->dropDownList($categorias, ['prompt' => '-- Selecciona --'])
            ->hint(Html::a('Administrar categorías', ['categoria/index'])) ?>

        <?php if ($model->isNewRecord && $pagos): ?>
            <div id="campo-pago" style="display: none;">
                <?= $form->field($model, 'pago')->dropDownList(
                    ArrayHelper::getColumn($pagos, 'label'),
                    ['prompt' => '-- Ninguno / otro gasto --']
                )->hint('Si elegís uno, queda marcado como pagado en los recordatorios.') ?>
            </div>
        <?php elseif (!$model->isNewRecord && $model->pagoCuota): ?>
            <div class="alert alert-info py-2 small">
                Este egreso marcó como pagado
                <strong><?= Html::encode($model->pagoCuota->nombre()) ?></strong>
                de <?= Html::encode(Prestamo::nombreMes(new DateTimeImmutable($model->pagoCuota->mes . '-01'))) ?>.
                Si lo eliminás, vuelve a quedar pendiente.
            </div>
        <?php endif; ?>

        <?= $form->field($model, 'medio_pago_id')->dropDownList($mediosPago, ['prompt' => '-- Sin especificar --'])
            ->hint(Html::a('Administrar medios de pago', ['medio-pago/index'])) ?>

        <div class="mb-3">
            <label class="form-label"><?= $model->getAttributeLabel('fecha') ?></label>
            <input type="text" class="form-control" disabled value="<?= $model->isNewRecord
                ? 'Automática (' . date('d/m/Y H:i') . ')'
                : date('d/m/Y H:i', strtotime($model->fecha)) ?>">
        </div>

        <div class="d-flex gap-2">
            <?= Html::submitButton('Guardar', ['class' => 'btn btn-primary']) ?>
            <?= Html::a('Cancelar', ['index'], ['class' => 'btn btn-outline-secondary']) ?>
        </div>

        <?php ActiveForm::end(); ?>
    </div>
</div>
<?php
if ($model->isNewRecord && $pagos) {
    $datos = Json::htmlEncode($pagos);
    $this->registerJs(<<<JS
(function () {
    var pagos = $datos;
    var \$campo = $('#campo-pago');
    var \$select = $('#movimiento-pago');
    var \$categoria = $('#movimiento-categoria_id');
    var elegido = \$select.val();
    var opciones = \$select.find('option[value!=""]').detach();

    function actualizar() {
        var esEgreso = $('#tipo-egreso').is(':checked');
        var cat = parseInt(\$categoria.val(), 10);
        \$select.find('option[value!=""]').remove();
        opciones.each(function () {
            if (pagos[this.value] && pagos[this.value].categoria_id === cat) {
                \$select.append(this);
            }
        });
        var hay = \$select.find('option[value!=""]').length > 0;
        \$select.val(\$select.find('option[value="' + elegido + '"]').length ? elegido : '');
        \$campo.toggle(esEgreso && hay);
        if (!esEgreso || !hay) {
            \$select.val('');
        }
    }

    \$select.on('change', function () {
        elegido = this.value;
        var p = pagos[this.value];
        if (!p) {
            return;
        }
        // Solo completa lo que esté vacío, para no pisar lo que ya se escribió
        if (!$('#movimiento-monto').val()) {
            $('#movimiento-monto').val(p.monto);
        }
        if (!$('#movimiento-motivo').val()) {
            $('#movimiento-motivo').val(p.motivo);
        }
        if (p.medio_pago_id) {
            $('#movimiento-medio_pago_id').val(p.medio_pago_id);
        }
    });
    \$categoria.on('change', actualizar);
    $('input[name="Movimiento[tipo]"]').on('change', actualizar);
    actualizar();
})();
JS
    );
}

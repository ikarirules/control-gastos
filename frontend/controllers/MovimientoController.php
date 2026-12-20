<?php

namespace frontend\controllers;

use common\models\Categoria;
use common\models\MedioPago;
use common\models\Movimiento;
use common\models\PagoCuota;
use frontend\models\MovimientoSearch;
use Yii;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

/**
 * Ingresos y egresos de dinero del usuario logueado.
 */
class MovimientoController extends Controller
{
    public function behaviors()
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => ['delete' => ['POST']],
            ],
        ];
    }

    public function actionIndex()
    {
        $searchModel = new MovimientoSearch();
        $query = $searchModel->query(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $searchModel->dataProvider($query),
            'totales' => Movimiento::caja($searchModel->mes, $query),
            'categorias' => Categoria::lista(),
            'mediosPago' => MedioPago::lista(),
        ]);
    }

    /**
     * Resumen de ingresos, egresos y saldo de cada mes, y gastos por categoría.
     *
     * @param string|null $periodo mes 'Y-m' del gráfico de categorías, o "todo" (por defecto, el último mes con movimientos)
     */
    public function actionHistorial($periodo = null)
    {
        $meses = Movimiento::historial();
        if ($periodo !== 'todo' && !in_array($periodo, array_column($meses, 'mes'), true)) {
            $periodo = $meses ? $meses[0]['mes'] : 'todo';
        }

        return $this->render('historial', [
            'meses' => $meses,
            'periodo' => $periodo,
            'categorias' => Movimiento::egresosPorCategoria($periodo === 'todo' ? null : $periodo),
        ]);
    }

    /**
     * @param string|null $tipo para abrir el formulario con "ingreso" o "egreso" ya elegido
     */
    public function actionCreate($tipo = null)
    {
        $model = new Movimiento(['user_id' => Yii::$app->user->id]);
        if (isset(Movimiento::tipos()[$tipo])) {
            $model->tipo = $tipo;
        }

        $pagos = PagoCuota::opcionesParaEgreso();

        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            if ($model->esIngreso() || !isset($pagos[$model->pago])) {
                $model->pago = null;
            }
            $tx = Yii::$app->db->beginTransaction();
            try {
                $model->save(false);
                $mensaje = 'Movimiento registrado.';
                if ($model->pago) {
                    list($ok, $texto) = PagoCuota::vincularEgreso($model, $model->pago);
                    if (!$ok) {
                        throw new \RuntimeException($texto);
                    }
                    $mensaje .= ' ' . $texto;
                }
                $tx->commit();
                Yii::$app->session->setFlash('success', $mensaje);
                return $this->redirect(['index']);
            } catch (\RuntimeException $e) {
                $tx->rollBack();
                $model->addError('pago', $e->getMessage());
            }
        }

        return $this->render('create', [
            'model' => $model,
            'categorias' => Categoria::lista(),
            'mediosPago' => MedioPago::lista(),
            'pagos' => $pagos,
        ]);
    }

    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            // Si el egreso marcaba un pago como pagado, el monto pagado sigue al del egreso
            if ($model->pagoCuota && (float) $model->pagoCuota->monto !== (float) $model->monto) {
                $model->pagoCuota->updateAttributes(['monto' => $model->monto]);
            }
            Yii::$app->session->setFlash('success', 'Movimiento actualizado.');
            return $this->redirect(['index', 'mes' => $model->mes()]);
        }

        return $this->render('update', [
            'model' => $model,
            'categorias' => Categoria::lista(),
            'mediosPago' => MedioPago::lista(),
        ]);
    }

    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $model->delete();
        Yii::$app->session->setFlash('success', 'Movimiento eliminado.');
        return $this->redirect(['index', 'mes' => $model->mes()]);
    }

    /**
     * Solo devuelve movimientos del usuario logueado.
     */
    protected function findModel($id)
    {
        $model = Movimiento::findOne(['id' => $id, 'user_id' => Yii::$app->user->id]);
        if ($model === null) {
            throw new NotFoundHttpException('El movimiento no existe.');
        }
        return $model;
    }
}

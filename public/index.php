<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Salud\Enum\ConsciousnessLevel;
use Salud\Enum\TriageLevel;
use Salud\Health\BmiCalculator;
use Salud\Health\BloodPressureClassifier;
use Salud\Health\HypertensionTreatment;
use Salud\Health\News2Result;
use Salud\Health\News2Score;
use Salud\Health\TriageService;
use Salud\Support\Html;
use Salud\Support\Request;
use Salud\Support\TriageScale;

header_remove('X-Powered-By');
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header('Permissions-Policy: geolocation=(), camera=(), microphone=()');
header("Content-Security-Policy: default-src 'self'; style-src 'self'; script-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");

$bmiCalculator = new BmiCalculator();
$bpClassifier = new BloodPressureClassifier();
$news2Score = new News2Score();
$triageService = new TriageService();
$hypertension = new HypertensionTreatment();

$enviado = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';

$nombre = Request::text('nombre', 120);
$fechaHora = Request::text('fechaHora', 32);
$sexo = Request::oneOf('sexo', ['M', 'F', 'O']);

$peso = Request::float('peso');
$altura = Request::float('altura');

$sistolica = Request::int('sistolica');
$diastolica = Request::int('diastolica');

$fr = Request::int('fr');
$spo2 = Request::int('spo2');
$temperatura = Request::float('temp');
$fc = Request::int('fc');
$dolor = Request::int('pain');
$oxigenoRaw = Request::oneOf('oxygen', ['0', '1']);
$oxigeno = $oxigenoRaw === '1';
$conscRaw = Request::oneOf('consc', ['A', 'C', 'V', 'P', 'U']);
$consc = $conscRaw !== null ? ConsciousnessLevel::from($conscRaw) : null;

$errores = [];
$faltantes = [];
$bmiResultado = null;
$bpResultado = null;
$tratamiento = null;
$news2Resultado = null;
$triageResultado = null;
$mostrarResultados = false;

/*
 * El formulario es de todo o nada: hasta que no estén todos los campos no se
 * calcula ningún resultado. Así se evita mostrar un NEWS2 o un triage parcial
 * que parezca válido cuando en realidad faltan datos.
 */
$camposObligatorios = [
    'nombre' => ['Nombre del paciente', $nombre],
    'fechaHora' => ['Fecha y hora de admisión', $fechaHora],
    'sexo' => ['Sexo', $sexo],
    'peso' => ['Peso', $peso],
    'altura' => ['Altura', $altura],
    'sistolica' => ['Presión sistólica', $sistolica],
    'diastolica' => ['Presión diastólica', $diastolica],
    'fr' => ['Frecuencia respiratoria', $fr],
    'spo2' => ['SpO2', $spo2],
    'oxygen' => ['Oxígeno suplementario', $oxigenoRaw],
    'temp' => ['Temperatura', $temperatura],
    'fc' => ['Frecuencia cardíaca', $fc],
    'pain' => ['Dolor', $dolor],
    'consc' => ['Conciencia (ACVPU)', $conscRaw],
];

foreach ($camposObligatorios as $campo => [$etiqueta, $valor]) {
    if ($enviado && $valor === null) {
        $faltantes[$campo] = $etiqueta;
    }
}

$formularioCompleto = $faltantes === [];

if ($enviado && !$formularioCompleto) {
    $errores['formulario'] = 'Complete todos los campos obligatorios para calcular los resultados.';
}

$fechaHoraValida = static function (string $valor): bool {
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})(?::(\d{2}))?$/', $valor, $partes) !== 1) {
        return false;
    }

    return checkdate((int) $partes[2], (int) $partes[3], (int) $partes[1])
        && (int) $partes[4] < 24
        && (int) $partes[5] < 60
        && (!isset($partes[6]) || (int) $partes[6] < 60);
};

if ($enviado && $formularioCompleto) {
    if ($fechaHora === null || !$fechaHoraValida($fechaHora)) {
        $errores['fechaHora'] = 'Introduzca una fecha y hora de admisión válidas.';
    }
    if ($peso === null || $peso < 1 || $peso > 500) {
        $errores['peso'] = 'El peso debe estar entre 1 y 500 kg.';
    }
    if ($altura === null || $altura < 0.3 || $altura > 3) {
        $errores['altura'] = 'La altura debe estar entre 0.3 y 3 m.';
    }
    if (
        $sistolica === null || $sistolica < 50 || $sistolica > 300
        || $diastolica === null || $diastolica < 20 || $diastolica > 200
        || $diastolica >= $sistolica
    ) {
        $errores['pa'] = 'Presión sistólica 50-300 y diastólica 20-200 mmHg; la diastólica debe ser menor que la sistólica.';
    }
    if ($fr === null || $fr < 0 || $fr > 60) {
        $errores['fr'] = 'La frecuencia respiratoria debe estar entre 0 y 60 rpm.';
    }
    if ($spo2 === null || $spo2 < 0 || $spo2 > 100) {
        $errores['spo2'] = 'La SpO2 debe estar entre 0 y 100 %.';
    }
    if ($temperatura === null || $temperatura < 20 || $temperatura > 50) {
        $errores['temp'] = 'La temperatura debe estar entre 20 y 50 °C.';
    }
    if ($fc === null || $fc < 0 || $fc > 300) {
        $errores['fc'] = 'La frecuencia cardíaca debe estar entre 0 y 300 bpm.';
    }
    if ($dolor === null || $dolor < 0 || $dolor > 10) {
        $errores['pain'] = 'El dolor debe estar entre 0 y 10.';
    }

    if ($errores === []) {
        $peso = (float) $peso;
        $altura = (float) $altura;
        $sistolica = (int) $sistolica;
        $diastolica = (int) $diastolica;
        $fr = (int) $fr;
        $spo2 = (int) $spo2;
        $temperatura = (float) $temperatura;
        $fc = (int) $fc;
        $dolor = (int) $dolor;
        $consc = $consc ?? ConsciousnessLevel::Alert;

        try {
            $bmi = $bmiCalculator->calculate($peso, $altura);
            $bmiResultado = ['imc' => $bmi, 'clasificacion' => $bmiCalculator->classify($bmi)];

            $bpResultado = $bpClassifier->classify($sistolica, $diastolica);
            $tratamiento = $hypertension->recommend($sistolica, $diastolica);

            $news2Resultado = $news2Score->assess(
                $fr,
                $spo2,
                (int) round($temperatura * 10),
                $sistolica,
                $fc,
                $consc,
                $oxigeno,
            );

            $triageResultado = $triageService->classify(
                $fc,
                $sistolica,
                $diastolica,
                false,
                false,
                $consc,
                $dolor,
                $fr,
                $spo2,
            );
        } catch (InvalidArgumentException $e) {
            $errores['calculo'] = $e->getMessage();
        }
    }
}

$mostrarResultados = $enviado
    && $formularioCompleto
    && $errores === []
    && $bmiResultado !== null
    && $bpResultado !== null
    && $tratamiento !== null
    && $news2Resultado instanceof News2Result
    && $triageResultado !== null;

$camposConError = array_keys($faltantes);
$mapaErrorCampo = [
    'fechaHora' => ['fechaHora'],
    'peso' => ['peso'],
    'altura' => ['altura'],
    'imc' => ['peso', 'altura'],
    'pa' => ['sistolica', 'diastolica'],
    'fr' => ['fr'],
    'spo2' => ['spo2'],
    'temp' => ['temp'],
    'fc' => ['fc'],
    'pain' => ['pain'],
    'consc' => ['consc'],
    'news2' => ['fr', 'spo2', 'temp', 'fc', 'consc'],
    'triage' => ['fc'],
];
foreach (array_keys($errores) as $clave) {
    foreach ($mapaErrorCampo[$clave] ?? [] as $campo) {
        if (!in_array($campo, $camposConError, true)) {
            $camposConError[] = $campo;
        }
    }
}

$tieneError = static fn (string $campo): bool => in_array($campo, $camposConError, true);

$primerError = null;
if ($faltantes !== []) {
    $primerError = (string) array_key_first($faltantes);
} else {
    $primerCampoError = [
        'fechaHora' => 'fechaHora',
        'peso' => 'peso',
        'altura' => 'altura',
        'imc' => 'peso',
        'pa' => 'sistolica',
        'fr' => 'fr',
        'spo2' => 'spo2',
        'temp' => 'temp',
        'fc' => 'fc',
        'pain' => 'pain',
        'consc' => 'consc',
        'news2' => 'fr',
        'triage' => 'fc',
    ];
    foreach ($primerCampoError as $clave => $campo) {
        if (isset($errores[$clave])) {
            $primerError = $campo;
            break;
        }
    }
}

$news2Parametros = [
    'respiratoryRate' => 'Frecuencia respiratoria',
    'spo2' => 'SpO2',
    'oxygen' => 'Oxígeno suplementario',
    'temperature' => 'Temperatura',
    'systolicBp' => 'Presión sistólica',
    'heartRate' => 'Frecuencia cardíaca',
    'consciousness' => 'Conciencia (ACVPU)',
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ENFER-DATS - Health Tech 2026</title>
    <link rel="icon" type="image/png" href="/PHP-logo.png">
    <link rel="stylesheet" href="styles.css">
    <script src="app.js" defer></script>
</head>
<body>
<header class="page-header">
    <div>
        <h1>ENFER-DATS <span class="brand">Health Tech</span></h1>
        <p>Valoración clínica orientativa · Guías actualizadas a 2026</p>
    </div>
    <span class="year-badge" title="Actualizado a 2026">2026</span>
</header>

<aside class="disclaimer" role="note">
    <strong>Herramienta educativa.</strong> Los resultados son de apoyo y no sustituyen el juicio
    clínico ni un sistema de triage validado. No introduzca datos identificables de pacientes reales.
</aside>

<main class="workspace<?= $mostrarResultados ? ' has-results' : '' ?>">
    <section class="form-card" id="formulario" aria-labelledby="form-title">
        <div class="form-head">
            <div>
                <h2 id="form-title">Admisión del paciente</h2>
                <p class="hint">Registre los datos al ingreso. Todos los campos son obligatorios y el cálculo se muestra sin salir de esta pantalla.</p>
            </div>
            <div class="progress-wrap" aria-hidden="true">
                <span class="progress-text"><span data-progress-count>0</span>/<span data-progress-total>14</span> campos</span>
                <span class="progress"><span class="progress-bar" data-progress-bar></span></span>
            </div>
        </div>

        <form method="post" action="index.php" autocomplete="off" id="clinical-form"
              data-clinical-form data-first-error="<?= Html::escape($primerError) ?>">
            <?php if ($enviado && $errores !== []): ?>
                <div class="error-summary" id="server-error" role="alert" tabindex="-1">
                    <p><strong>No se pudieron calcular los resultados.</strong>
                        <?php if ($faltantes !== []): ?>
                            Faltan <?= count($faltantes) ?> campos obligatorios:
                        <?php endif; ?>
                    </p>
                    <?php if ($faltantes !== []): ?>
                        <ul class="missing-list">
                            <?php foreach ($faltantes as $campo => $etiqueta): ?>
                                <li><a href="#<?= Html::escape($campo) ?>"><?= Html::escape($etiqueta) ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                    <?php foreach ($errores as $clave => $mensaje): ?>
                        <?php if ($clave === 'formulario'): continue; endif; ?>
                        <p class="error-line"><?= Html::escape($mensaje) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="error-summary" id="client-error" role="alert" hidden>
                <p><strong>Faltan datos.</strong> Complete todos los campos obligatorios para calcular los resultados.</p>
                <ul class="missing-list" data-missing-list></ul>
            </div>

            <ol class="steps" aria-label="Pasos del formulario">
                <li>
                    <button type="button" class="step-tab is-active" data-step-target="1" aria-current="step">
                        <span>1</span> Paciente
                    </button>
                </li>
                <li>
                    <button type="button" class="step-tab" data-step-target="2">
                        <span>2</span> Medidas
                    </button>
                </li>
                <li>
                    <button type="button" class="step-tab" data-step-target="3">
                        <span>3</span> Signos vitales
                    </button>
                </li>
            </ol>

            <section class="step is-active" data-step="1" aria-labelledby="step-1-title">
                <h3 id="step-1-title">Paciente</h3>
                <div class="field-grid">
                    <div class="field full">
                        <label for="nombre">Nombre del paciente <span class="req">*</span></label>
                        <input id="nombre" type="text" name="nombre" maxlength="120" placeholder="Ej: Juan Pérez"
                               value="<?= Html::escape($nombre) ?>" required
                               aria-invalid="<?= $tieneError('nombre') ? 'true' : 'false' ?>">
                    </div>
                    <div class="field">
                        <label for="fechaHora">Fecha y hora de admisión <span class="req">*</span></label>
                        <input id="fechaHora" type="datetime-local" name="fechaHora"
                               value="<?= Html::escape($fechaHora) ?>" required
                               aria-invalid="<?= $tieneError('fechaHora') ? 'true' : 'false' ?>">
                    </div>
                    <div class="field">
                        <label for="sexo">Sexo <span class="req">*</span></label>
                        <select id="sexo" name="sexo" required
                                aria-invalid="<?= $tieneError('sexo') ? 'true' : 'false' ?>">
                            <option value="">Seleccione</option>
                            <option value="M"<?= Html::selected($sexo === 'M') ?>>Masculino</option>
                            <option value="F"<?= Html::selected($sexo === 'F') ?>>Femenino</option>
                            <option value="O"<?= Html::selected($sexo === 'O') ?>>Otro / No especificado</option>
                        </select>
                    </div>
                </div>
            </section>

            <section class="step" data-step="2" aria-labelledby="step-2-title">
                <h3 id="step-2-title">Antropometría y presión arterial</h3>
                <div class="field-grid">
                    <div class="field">
                        <label for="peso">Peso (kg) <span class="req">*</span></label>
                        <input id="peso" type="number" step="0.1" min="1" max="500" name="peso"
                               placeholder="Ej: 70.5" value="<?= Html::escape($peso === null ? null : (string) $peso) ?>"
                               required aria-invalid="<?= $tieneError('peso') ? 'true' : 'false' ?>">
                    </div>
                    <div class="field">
                        <label for="altura">Altura (m) <span class="req">*</span></label>
                        <input id="altura" type="number" step="0.01" min="0.3" max="3" name="altura"
                               placeholder="Ej: 1.70" value="<?= Html::escape($altura === null ? null : (string) $altura) ?>"
                               required aria-invalid="<?= $tieneError('altura') ? 'true' : 'false' ?>">
                    </div>
                    <div class="field">
                        <label for="sistolica">Sistólica (mmHg) <span class="req">*</span></label>
                        <input id="sistolica" type="number" min="50" max="300" name="sistolica"
                               placeholder="Ej: 120" value="<?= Html::escape($sistolica === null ? null : (string) $sistolica) ?>"
                               required aria-invalid="<?= $tieneError('sistolica') ? 'true' : 'false' ?>">
                    </div>
                    <div class="field">
                        <label for="diastolica">Diastólica (mmHg) <span class="req">*</span></label>
                        <input id="diastolica" type="number" min="20" max="200" name="diastolica"
                               placeholder="Ej: 80" value="<?= Html::escape($diastolica === null ? null : (string) $diastolica) ?>"
                               required aria-invalid="<?= $tieneError('diastolica') ? 'true' : 'false' ?>">
                    </div>
                </div>
                <p class="hint">Clasificación ISH 2026: normal hasta 129/80 · elevada 130-139/80-89 ·
                    grado 1 140-159/90-99 · grado 2 ≥160/100.</p>
            </section>

            <section class="step" data-step="3" aria-labelledby="step-3-title">
                <h3 id="step-3-title">Signos vitales y conciencia</h3>
                <div class="field-grid">
                    <div class="field">
                        <label for="fr">Frec. respiratoria (rpm) <span class="req">*</span></label>
                        <input id="fr" type="number" min="0" max="60" name="fr"
                               placeholder="Ej: 18" value="<?= Html::escape($fr === null ? null : (string) $fr) ?>"
                               required aria-invalid="<?= $tieneError('fr') ? 'true' : 'false' ?>">
                    </div>
                    <div class="field">
                        <label for="spo2">SpO2 (%) <span class="req">*</span></label>
                        <input id="spo2" type="number" min="0" max="100" name="spo2"
                               placeholder="Ej: 95" value="<?= Html::escape($spo2 === null ? null : (string) $spo2) ?>"
                               required aria-invalid="<?= $tieneError('spo2') ? 'true' : 'false' ?>">
                    </div>
                    <div class="field">
                        <label for="oxygen">Oxígeno suplementario <span class="req">*</span></label>
                        <select id="oxygen" name="oxygen" required
                                aria-invalid="<?= $tieneError('oxygen') ? 'true' : 'false' ?>">
                            <option value="0"<?= Html::selected($oxigenoRaw === '0' || $oxigenoRaw === null) ?>>Aire ambiente</option>
                            <option value="1"<?= Html::selected($oxigenoRaw === '1') ?>>Oxígeno suplementario</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="temp">Temperatura (°C) <span class="req">*</span></label>
                        <input id="temp" type="number" step="0.1" min="20" max="50" name="temp"
                               placeholder="Ej: 36.5" value="<?= Html::escape($temperatura === null ? null : (string) $temperatura) ?>"
                               required aria-invalid="<?= $tieneError('temp') ? 'true' : 'false' ?>">
                    </div>
                    <div class="field">
                        <label for="fc">Frec. cardíaca (bpm) <span class="req">*</span></label>
                        <input id="fc" type="number" min="0" max="300" name="fc"
                               placeholder="Ej: 88" value="<?= Html::escape($fc === null ? null : (string) $fc) ?>"
                               required aria-invalid="<?= $tieneError('fc') ? 'true' : 'false' ?>">
                    </div>
                    <div class="field">
                        <label for="pain">Dolor (0-10) <span class="req">*</span></label>
                        <input id="pain" type="number" min="0" max="10" name="pain"
                               placeholder="Ej: 3" value="<?= Html::escape($dolor === null ? null : (string) $dolor) ?>"
                               required aria-invalid="<?= $tieneError('pain') ? 'true' : 'false' ?>">
                    </div>
                    <div class="field full">
                        <label for="consc">Conciencia (ACVPU) <span class="req">*</span></label>
                        <select id="consc" name="consc" required
                                aria-invalid="<?= $tieneError('consc') ? 'true' : 'false' ?>">
                            <option value="">Seleccione</option>
                            <option value="A"<?= Html::selected($conscRaw === 'A') ?>>Alerta</option>
                            <option value="C"<?= Html::selected($conscRaw === 'C') ?>>Confusión de nueva aparición</option>
                            <option value="V"<?= Html::selected($conscRaw === 'V') ?>>Responde a la voz</option>
                            <option value="P"<?= Html::selected($conscRaw === 'P') ?>>Responde al dolor</option>
                            <option value="U"<?= Html::selected($conscRaw === 'U') ?>>No responde</option>
                        </select>
                    </div>
                </div>
            </section>

            <div class="form-actions">
                <button type="button" class="button-secondary" data-step-prev hidden>&larr; Anterior</button>
                <button type="button" class="button-secondary" data-step-next>Continuar &rarr;</button>
                <button type="submit" class="button-primary" data-submit>Calcular resultados</button>
                <a class="button-link" href="index.php">Limpiar</a>
            </div>
        </form>
    </section>

    <aside class="results" id="resultados" aria-live="polite">
        <?php if ($mostrarResultados): ?>
            <div class="results-head">
                <div>
                    <h2>Respuesta rápida</h2>
                    <p class="hint">Cálculo completo · <?= Html::escape($fechaHora) ?></p>
                </div>
                <a class="button-link" href="#formulario">Editar</a>
            </div>

            <article class="result-card patient-answer triage-<?= Html::escape($triageResultado->value) ?>">
                <span class="eyebrow">Para el paciente o familiar</span>
                <h3>¿Por qué no me atienden?</h3>
                <p class="result-main">
                    <strong><?= Html::escape($triageResultado->patientLabel()) ?></strong>
                    <span>Espera máxima: <?= Html::escape($triageResultado->waitTime()) ?></span>
                </p>
                <p><?= Html::escape($triageResultado->patientExplanation()) ?></p>
                <p class="alert">Si el dolor, la falta de aire, el desmayo, la confusión o el sangrado
                    empeoran, avise de inmediato al personal.</p>
            </article>

            <section class="triage-explainer compact" aria-labelledby="triage-result-title">
                <h3 id="triage-result-title" class="section-title">Escala de prioridades</h3>
                <p class="hint">Los colores indican gravedad, no orden de llegada.</p>
                <?= TriageScale::render($triageResultado) ?>
            </section>

            <h3 class="section-title">Resumen clínico para el profesional</h3>

            <article class="result-card professional-summary">
                <div class="summary-grid">
                    <div>
                        <span>Triage</span>
                        <strong><?= Html::escape($triageResultado->label()) ?></strong>
                    </div>
                    <div>
                        <span>NEWS2</span>
                        <strong><?= $news2Resultado->total ?> pts · <?= Html::escape($news2Resultado->risk) ?></strong>
                    </div>
                    <div>
                        <span>Presión arterial</span>
                        <strong><?= Html::escape((int) $sistolica . '/' . (int) $diastolica) ?> · <?= Html::escape($bpResultado) ?></strong>
                    </div>
                    <div>
                        <span>IMC</span>
                        <strong><?= Html::escape((string) $bmiResultado['imc']) ?> · <?= Html::escape($bmiResultado['clasificacion']) ?></strong>
                    </div>
                </div>
            </article>

            <article class="result-card">
                <h3>IMC</h3>
                <p class="result-main"><strong><?= Html::escape((string) $bmiResultado['imc']) ?></strong>
                    <span><?= Html::escape($bmiResultado['clasificacion']) ?></span></p>
            </article>

            <article class="result-card">
                <h3>Presión arterial</h3>
                <p class="result-main"><strong><?= Html::escape($bpResultado) ?></strong>
                    <span><?= Html::escape((int) $sistolica . '/' . (int) $diastolica) ?> mmHg</span></p>
                <dl class="result-details">
                    <dt>Conducta</dt><dd><?= Html::escape($tratamiento['conducta']) ?></dd>
                    <dt>Fármaco</dt><dd><?= Html::escape($tratamiento['farmaco']) ?></dd>
                    <dt>Dosis</dt><dd><?= Html::escape($tratamiento['dosis']) ?></dd>
                    <dt>Vía</dt><dd><?= Html::escape($tratamiento['via']) ?></dd>
                </dl>
                <p class="source">Fuente: <?= Html::escape(HypertensionTreatment::SOURCE) ?>.</p>
            </article>

            <article class="result-card">
                <h3>NEWS2</h3>
                <p class="result-main"><strong><?= $news2Resultado->total ?> puntos</strong>
                    <span>Riesgo <?= Html::escape($news2Resultado->risk) ?></span></p>
                <?php if ($news2Resultado->singleParameterThree): ?>
                    <p class="alert">Atención: un parámetro puntúa 3 de forma aislada; requiere valoración médica.</p>
                <?php endif; ?>
                <p><?= Html::escape($news2Resultado->clinicalResponse()) ?></p>
                <details>
                    <summary>Desglose por parámetro</summary>
                    <ul class="breakdown">
                        <?php foreach ($news2Parametros as $clave => $etiqueta): ?>
                            <li><?= Html::escape($etiqueta) ?>: <?= $news2Resultado->parameters[$clave] ?></li>
                        <?php endforeach; ?>
                    </ul>
                </details>
            </article>

            <article class="result-card">
                <h3>Triage orientativo</h3>
                <p class="result-main"><strong><?= Html::escape($triageResultado->label()) ?></strong></p>
                <dl class="result-details">
                    <dt>Espera máxima</dt><dd><?= Html::escape($triageResultado->waitTime()) ?></dd>
                </dl>
                <p><?= Html::escape($triageResultado->description()) ?></p>
            </article>
        <?php else: ?>
            <div class="empty-state">
                <?php if ($enviado && $errores !== []): ?>
                    <h2>Sin resultados todavía</h2>
                    <p>Corrija los campos señalados y vuelva a pulsar <strong>Calcular resultados</strong>.
                        Mientras tanto, así se prioriza la atención:</p>
                <?php else: ?>
                    <h2>¿Cómo funciona el triage?</h2>
                    <p>No se atiende por orden de llegada: se prioriza según la gravedad. Complete los 3 pasos
                        para obtener la prioridad orientativa y una explicación clara para el paciente.</p>
                <?php endif; ?>
            </div>
            <section class="triage-explainer" aria-labelledby="triage-info-title">
                <h3 id="triage-info-title">Se atiende por gravedad, no por orden de llegada</h3>
                <?= TriageScale::render() ?>
                <div class="why-box">
                    <h4>¿Por qué atienden a otros antes que a mí?</h4>
                    <p>Porque el triage no mide quién llegó primero, sino quién tiene más riesgo vital.
                        Una persona con dolor en el pecho, dificultad para respirar, desmayo o alteración
                        de la conciencia pasa antes que otra con un problema menor, aunque haya llegado
                        después.</p>
                    <p>Si sus síntomas empeoran, avise inmediatamente al personal de admisión o de guardia.</p>
                </div>
                <details class="triage-details">
                    <summary>¿Qué significa cada color?</summary>
                    <ul>
                        <?php foreach (TriageLevel::cases() as $nivel): ?>
                            <li>
                                <span class="triage-dot triage-<?= Html::escape($nivel->value) ?>" aria-hidden="true"></span>
                                <strong><?= Html::escape($nivel->shortLabel()) ?>:</strong>
                                <?= Html::escape($nivel->description()) ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </details>
            </section>
        <?php endif; ?>
    </aside>
</main>

<footer class="page-footer">
    <p>ENFER-DATS &middot; Proyecto educativo de Health Tech &middot; Actualizado a 2026 &middot; PHP 8.2+</p>
</footer>
</body>
</html>

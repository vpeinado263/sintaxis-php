# ENFER-DATS - Health Tech

Aplicación PHP de apoyo al triaje clínico: IMC, clasificación de presión
arterial, recomendación de tratamiento, score NEWS2 y prioridad de atención.
Proyecto de portafolio con PHP 8.2+, PSR-4, tipado estricto, tests y Docker.

Formulario actualizado a **2026**: flujo por pasos sin scroll, validación de todos
los campos antes de calcular y clasificación de presión arterial según la guía
**ISH 2026**.

> **Aviso:** herramienta educativa. No sustituye el juicio clínico ni un sistema
> de triage validado. No debe usarse con datos identificables de pacientes reales.

## Stack

- PHP 8.2+ (`declare(strict_types=1)`)
- Composer con autoload PSR-4 (`Salud\`)
- PHPUnit 11
- PHPStan 2 (nivel 8)
- Docker / Docker Compose
- GitHub Actions (matriz PHP 8.2, 8.3 y 8.4)

## Estructura

```
src/
  Enum/          TriageLevel, ConsciousnessLevel (ACVPU)
  Health/        BmiCalculator, BloodPressureClassifier, HypertensionTreatment,
                 News2Score/News2Result, TriageService, DosageCalculator
  Support/       Html (escape de salida), Request (lectura de entrada),
                 TriageScale (escala visual de prioridades)
public/          Front controller (index.php), estilos y asistente del formulario
                 (app.js, mejora progresiva: sin JS se muestran todos los campos)
tests/           Suite PHPUnit organizada por dominio
```

## Respuesta para el paciente y para el profesional

Tras completar el formulario, la aplicación muestra dos lecturas del mismo
resultado:

- **Paciente o familiar**: una respuesta breve a «¿por qué no me atienden?»,
  con la prioridad asignada, la espera máxima orientativa y una explicación en
  lenguaje claro.
- **Profesional**: resumen inmediato de triage, NEWS2, presión arterial e IMC,
  seguido del detalle clínico y la conducta recomendada.

> No se calcula nada hasta que todos los campos estén completos.

## Educación sobre el triage

La pantalla de admisión incluye una escala visual de prioridades (negro, rojo,
naranja, amarillo, verde y azul) con la espera máxima orientativa de cada nivel.
Responde en lenguaje claro a dos preguntas habituales en urgencias:

- **¿Por qué no me atienden?** Porque el orden de atención depende de la
  gravedad y del riesgo vital, no del orden de llegada.
- **¿Por qué atienden a otros antes que a mí?** Porque otra persona presenta
  signos de mayor riesgo (dolor torácico, dificultad respiratoria, desmayo,
  alteración de la conciencia) y debe estabilizarse primero.

Cuando el formulario se envía incompleto, la explicación aparece igualmente,
junto con el aviso de acudir al personal si los síntomas empeoran. Tras el
cálculo, la escala resalta la prioridad obtenida.

## Puesta en marcha

```bash
composer install
composer test      # PHPUnit
composer lint      # php -l sobre src, public y tests
composer analyse   # PHPStan nivel 8
composer check     # lint + análisis estático + tests
composer serve     # http://localhost:8000
```

### Docker

```bash
docker compose up --build
# http://localhost:8000

APP_PORT=8080 docker compose up --build   # si 8000 está ocupado
```

La imagen instala solo dependencias de producción y el bind mount únicamente
expone `public/` y `src/`, sin ocultar el `vendor/` construido en la imagen.

## Decisiones clínicas

- **NEWS2** implementa ACVPU correctamente: solo *Alerta* puntúa 0; confusión,
  voz, dolor y ausencia de respuesta puntúan **3**. Se aplica la regla del RCP de
  **3 en un parámetro aislado** (riesgo bajo-medio) y se devuelve el desglose por
  parámetro. La escala 2 de SpO2 (riesgo de hipercapnia) no se aplica de forma
  automática.
- **Presión arterial** se clasifica según la guía **ISH 2026** evaluando sistólica
  y diastólica por separado y tomando la categoría más alta:
  normal hasta 129/80 (por tanto, **120/80 es normal**), presión elevada
  130-139/80-89, hipertensión grado 1 140-159/90-99, grado 2 ≥ 160/100 y crisis
  hipertensiva ≥ 180/120. Los valores discordantes no quedan subclasificados.
- **Formulario completo**: no se calcula ningún resultado hasta que estén todos
  los campos. Si falta alguno, se muestra un resumen de errores, se resaltan los
  campos y se lleva al paso correspondiente. La misma validación se aplica en
  servidor (sin depender de JavaScript).
- **Tratamiento** delega en el clasificador: la recomendación no puede contradecir
  al estadio. Incluye hipotensión, presión elevada y conducta ante crisis.
- **Triage** es una heurística documentada con banderas rojas (paro, alteración
  de conciencia, dolor ≥ 8, hipotensión, hipoxemia, bradipnea), no un sistema
  validado tipo Manchester/ESI/START.

## Seguridad

- Escape de toda salida dinámica con `Salud\Support\Html::escape()`.
- Entrada normalizada y restringida con `Salud\Support\Request`.
- Formulario **POST** y `Cache-Control: no-store`: los datos del paciente no
  viajan en la URL ni quedan en cachés intermedias.
- Cabeceras `Content-Security-Policy` (`script-src 'self'`, sin scripts inline),
  `X-Frame-Options`, `nosniff`, `Referrer-Policy` y `Permissions-Policy`; se
  elimina `X-Powered-By`.
- El asistente por pasos usa `public/app.js` solo como mejora progresiva: sin
  JavaScript se muestran todas las secciones y la validación del servidor sigue
  siendo la autoridad.
- Sin persistencia ni cookies: no hay datos almacenados ni acciones de escritura.

## Tests

La suite cubre límites de clasificación, contracciones clínicas, banderas rojas,
validación de rangos, escape HTML y parsing de entrada:

```bash
composer test
```

## Limitaciones

- NEWS2 no implementa la escala 2 de SpO2 ni la valoración de respuesta clínica
  completa.
- El triage es orientativo y no reemplaza protocolos institucionales.
- El cálculo de dosis (`DosageCalculator`) no incluye dosis máximas ni ajuste
  renal/hepático; no se expone en la interfaz.

# format_cards en Moodle 5.x — análisis de compatibilidad

Plugin: `format_cards` v1.5.1 (`2025042200`), University of Essex.
Entorno de prueba: Moodle 5.2.6+ (Build 20261208), PHP 8.3, PostgreSQL 16, tema Boost, depuración DEVELOPER.
Fecha: 2026-12-21.

> **Estado:** los cambios C1–C6, E1–E6, L1, L3, L4, L6 y G1–G6 están **aplicados** en la v1.6.0 (`2026122100`). L2 y L5 se dejaron como estaban, a propósito. La sección 5 explica cómo se aplicó cada cambio y los resultados de las pruebas (5 rondas).

## 1. Resumen

El plugin **carga y funciona en Moodle 5.2**: no hay errores fatales y todas sus clases cargan. Además, ninguna de ellas sobrescribe métodos del núcleo que estén obsoletos. Las páginas del curso, de sección y de subsección, el modo edición, los formularios, los cortes de sección y la copia de seguridad y restauración funcionan.

Para que funcione **correctamente** en 5.x hacen falta cambios en cuatro grupos:

| Prioridad | Qué | Cambios |
|---|---|---|
| Alta | Funciones rotas o APIs obsoletas en 5.x | C1 – C4 |
| Media | Estilos de Bootstrap 4 que se eliminan en Moodle 6.0 | C5 – C6 |
| Alta / media | Errores del plugin detectados en las pruebas (algunos ya existían en 4.x) | E1 – E6 |
| Baja | Limpieza de código para Moodle 4.1 – 4.4 | L1 – L6 |
| Solicitado | Quitar la integración con `format_grid` y depender solo de `format_topics` | G1 – G6 |

Lo más visible para el usuario:
- El botón de **restricciones** (candado) de cada tarjeta **no abre la ventana emergente (popover)** en 5.x.
- Las **imágenes de las tarjetas nunca se redimensionan**.
- **Resaltar una sección** emite un aviso de función obsoleta en 5.2.

## 2. Cambios necesarios

### Alta prioridad — compatibilidad 5.x

#### C1. `version.php`: declarar las versiones de 5.x

```php
$plugin->supported = [ 401, 500 ];   // actual: 5.1 y 5.2 aparecen como "no soportadas"
```

En 5.1 y 5.2 la comprobación de plugins muestra el aviso de versión no soportada. No bloquea la instalación.

Propuesta: decidir si se mantiene el soporte de 4.x. Si el objetivo es solo 5.x:

```php
$plugin->requires  = 2025041400;      // Moodle 5.0
$plugin->supported = [500, 502];
$plugin->dependencies = ['format_topics' => 2025041400];
```

Si se fija `requires` en 5.0, se puede eliminar todo el código para 4.1–4.4 (ver L1).

#### C2. Popover de restricciones: atributos de Bootstrap 5

Archivo: `templates/local/content/availability.mustache`

```html
<button ... data-toggle="popover" data-content="{{text}}" data-html="true">
```

Moodle 5.0 pasó a Bootstrap 5. En 5.2, `theme_boost/loader` solo inicializa `[data-bs-toggle="popover"]`. La capa de compatibilidad `theme_boost/bs4-compat` es un módulo obsoleto que **no se carga solo**; lo comprobé en la página del curso y no aparece.

Además, `amd/src/cards.js` anula el clic del botón para que no abra la sección. El resultado es que el candado no hace nada.

Cambio:

```html
<button type="button" ... data-bs-toggle="popover" data-bs-content="{{text}}" data-bs-html="true">
```

Si se quiere seguir dando soporte a 4.x a la vez, hay que poner los dos juegos de atributos o elegir según `moodle500orlater`.

#### C3. `course_set_marker()` está obsoleta desde 5.2

Lugares donde se usa:
- `classes/courseformat/stateactions.php`: `section_highlight()` y `section_unhighlight()`.
- `format.php`: parámetro `marker`.

Comprobado: al resaltar o quitar el resaltado de una sección sale este aviso:

> `course_set_marker has been deprecated since 5.2 … Use core_courseformat\local\sectionactions::set_marker instead (MDL-86860)`

Se eliminará en 6.0.

La función que la sustituye **solo existe desde 5.2**. Lo comprobé en las ramas oficiales:
- `MOODLE_500_STABLE` y `MOODLE_501_STABLE` no tienen `sectionactions::set_marker()` ni `remove_all_markers()`.
- En esas versiones, `format_topics` sigue usando `course_set_marker()`, que allí no está obsoleta.

Cambio, igual que `format_topics` 5.2:

```php
$sectionactions = \core_courseformat\formatactions::section($course->id);
if (method_exists($sectionactions, 'set_marker')) {      // Moodle 5.2+
    // Resaltar.
    $sectioninfo = get_fast_modinfo($course->id)->get_section_info($section->section);
    $sectionactions->set_marker($sectioninfo, true);
    // Quitar resaltado.
    $sectionactions->remove_all_markers();
} else {                                                  // Moodle 5.0 y 5.1
    course_set_marker($course->id, $section->section);    // 0 para quitar el resaltado.
}
```

Si `requires` se fija en 5.2, basta con la primera rama.

Sobre `format.php`: en 5.x `course/view.php` ya procesa `marker` (con su propio aviso de obsolescencia), y después cards lo vuelve a procesar. Hay que dejar el bloque igual que el de `format_topics/format.php` de 5.2, o quitarlo.

#### C4. Inicializar el componente del curso igual que el núcleo 5.x

Archivo: `templates/local/content.mustache`

```js
component.init('{{#moodle500orlater}}#{{/moodle500orlater}}course-format-{{uniqid}}', {}, {{sectionreturn}});
```

En 5.x, `core_courseformat/local/content.init()` recibe un **cuarto parámetro, `pageSectionId`**. El núcleo lo usa en la página de sección (`course/section.php`) para:
- no reordenar la lista de secciones;
- recargar las actividades editadas con el `pagesectionid` correcto.

Cards no lo pasa.

Además, `sectionreturn` solo se rellena cuando la navegación de sección está activa. Con el valor por defecto de Boost (navegación «ninguna»), en la página de sección se genera `init('…', {}, )`. Eso deja `sectionReturn` sin definir, en vez de `null` o el número de sección.

Cambio: `export_for_template()` del núcleo ya entrega `pagesectionid`, así que basta con el ajuste en la plantilla.

```js
component.init('#course-format-{{uniqid}}', {}, {{sectionreturn}},
    {{#pagesectionid}}{{.}}{{/pagesectionid}}{{^pagesectionid}}null{{/pagesectionid}});
```

En `classes/output/courseformat/content.php`, hay que asignar `$data->sectionreturn = $singlesection` aunque no haya navegación. Así se respeta el `'null'` que pone el núcleo en la página del curso.

### Prioridad media — Bootstrap 4 obsoleto (se elimina en Moodle 6.0)

Moodle 5.x conserva estos estilos en `theme/boost/scss/moodle/bs4-compat.scss`, marcados como obsoletos (MDL-84465, se eliminan en 6.0). Con `themedesignermode` o en Behat aparecen con un borde rojo y el texto «Deprecated style in use».

#### C5. `sr-only` → `visually-hidden`

Archivos:
- `sectionnavigation.mustache`
- `sectionselector.mustache`
- `completion.mustache`
- `section/break.mustache`

En total son 8 apariciones. Basta con sustituir la clase.

#### C6. `card-deck` → maquetación propia

Archivos:
- `content.mustache`
- `classes/output/courseformat/content/section/cmlist.php` (las tarjetas de subsecciones)
- `styles.css`

`card-deck` ya no existe en Bootstrap 5. En 5.x solo funciona gracias a la capa de compatibilidad.

`dashboard-card-deck` y `dashboard-card` ya no tienen estilos en el núcleo 5.2; solo los define el `styles.css` del plugin, que sí los cubre.

Cambio: definir en `styles.css` el contenedor de tarjetas (flex con `gap` o grid) y dejar de usar `card-deck`. También se puede mantener el nombre de clase con estilos propios, pero sin depender de los del tema.

### Errores encontrados en las pruebas

Algunos ya existían en 4.x, pero impiden que el plugin funcione correctamente en 5.x.

#### E1. `resize_card_image()` nunca redimensiona (alta)

Archivo: `lib.php`

```php
$images = $storage->get_area_files(...);
if (empty($originalimage)) {   // la variable aún no existe: siempre está vacía
    return;
}
$originalimage = reset($images);
```

La función siempre sale antes de hacer nada.

Comprobado:
- Una imagen de 1000×1000 sigue en 1000×1000 tras llamar a la función.
- Una de 800×800 subida por el formulario se guarda sin cambios.

Las imágenes grandes se sirven a tamaño completo en cada tarjeta.

Además, el archivo original se borra dos veces: antes y dentro del `try`.

Cambio:
- Comprobar `empty($images)`.
- Borrar el original una sola vez, después de crear el nuevo.

`resize_image()` sigue existiendo en `lib/gdlib.php` de 5.2.

#### E2. `format_cards_tidy_orphaned_images()` falla sin barra de progreso (media)

Archivo: `locallib.php`

El parámetro `$progress` admite `null` por defecto, pero el bucle llama a `$progress->update()` sin comprobarlo.

Comprobado: `Error: Call to a member function update() on null`.

Cambio: usar `$progress?->update(...)`.

#### E3. Los cortes de sección quedan huérfanos al borrar un curso (media)

El plugin no sobrescribe `delete_format_data()`. Es el método que el núcleo llama al borrar el contenido de un curso, en `lib/moodlelib.php`.

Comprobado: después de borrar el curso de prueba restaurado, quedó una fila en `mdl_format_cards_break` apuntando a un curso que ya no existe.

Cambio:

```php
#[\Override]
public function delete_format_data() {
    parent::delete_format_data();
    foreach (section_break::get_breaks_for_course($this->get_courseid()) as $break) {
        $break->delete();
    }
}
```

#### E4. Duplicar una sección no copia su imagen de tarjeta (baja)

El método `duplicate_section()` del núcleo (desde 4.2) copia las opciones de formato y los archivos de `course/section`, pero no los de `format_cards/image`. La sección duplicada se muestra con el patrón geométrico por defecto.

Cambio: sobrescribir `duplicate_section()`, llamar al padre y copiar el área `format_cards/image` al id de la nueva sección.

Esto lo deduzco de leer el código; no lo ejecuté.

#### E5. `format_cards_pluginfile()` sirve las imágenes sin comprobar el acceso (media, seguridad)

La función no llama a `require_course_login()`. Cualquiera que conozca la URL puede descargar la imagen de una tarjeta, aunque no tenga sesión iniciada ni esté matriculado.

Cambio:
- Llamar a `require_course_login($course, true)` al principio.
- Comprobar que `$file` existe; si no, `send_file_not_found()`.

Cuidado con el contexto de sistema que hoy también se acepta: si no se usa, conviene restringirlo a `CONTEXT_COURSE`.

#### E6. `cli/update_course_format.php --course-format=X` falla con error de SQL (media)

Este error ya existía en la versión original y apareció al probar G4. `get_in_or_equal()` devuelve `= :p` o `IN (...)`, pero el script lo añadía sin el nombre de la columna. Con `--course-format=X` generaba `... AND = $3` y lanzaba `dml_read_exception`. La corrección es `$select[] = "id $sql";`.

### Baja prioridad — limpieza

**L1. Código para versiones anteriores a 5.0**

Solo aplica si se fija `requires` en 5.0. Son comprobaciones de `$CFG->version` que en 5.x siempre dan el mismo resultado:

| Archivo | Código para 4.x |
|---|---|
| `lib.php` | `externallib.php` para 4.1 en `inplace_editable_update_section_name()`; rama < 4.4 en `get_view_url()`; método `get_sectionnum()` (shim < 4.4, además `get_section_number()` ya no existe en 5.2) |
| `format.php` | `set_section_number()` (ya no existe en 5.2) y carga de `topics/format.js` |
| `content/section.php` | `>= 2024100700` en `show_as_card()` y `get_section_completion()` |
| `content/section/cmlist.php` | `< 2024100700` |
| `content/section/header.php` | `method_exists(... 'is_delegated')`, `>= 2024042200` |
| `content/sectionnavigation.php` | `>= 2024100700` |
| `versionable_template.php` y plantillas | `moodle403orlater`, `moodle404orlater`, `moodle405orlater`, `moodle500orlater` |

**L2. `header.php`: el truco `$data->controlmenu = true` para ocultar «ir a la sección»** — *corregido tras aplicar: no se quita*

El análisis inicial decía que no tenía efecto en 5.2, y **era incorrecto**. `section/content.mustache` del núcleo 5.2 sigue usando `{{#header}} … {{^controlmenu}}{{> section_goto}}` a nivel de cabecera. Si se quita el truco, el enlace «ir a la sección» vuelve a salir dentro de cada tarjeta. Se conserva; solo se simplificó el código que lo rodea (L1).

**L3. `section.mustache` y `card.mustache` emiten `data-sectionreturnid`**

El núcleo 5.x ya no lo usa; ahora usa `data-sectionreturnnum`. No hace daño, pero conviene alinearlo con la plantilla del núcleo, que además añade la clase `section-list` y `headinglevel`.

*Al aplicarlo:* se cambió a `data-sectionreturnnum`. La clase `section-list` **no** se añadió a propósito: el núcleo tiene estilos para `.course-content ul.section-list` que cambiarían la rejilla de tarjetas.

**L4. Atributo `#[\Override]`**

Las sobrescrituras de las clases de salida, del renderer, del formulario y del persistente no llevan el atributo. Es opcional, pero ayuda a detectar cambios del núcleo en el futuro.

**L5. El parámetro antiguo `topic`**

`course/view.php?topic=N` produce un aviso de «redirect before you start page output», porque en 5.x `format.php` se ejecuta después de empezar la salida. A `format_topics` 5.2 le pasa lo mismo, así que es opcional quitarlo.

*Al aplicarlo:* se mantiene igual que en `format_topics`, para no romper enlaces antiguos.

**L6. Dependencia `format_topics => 2022112800`**

Hay que actualizarla junto con C1.

### Quitar la integración con `format_grid` (G1 – G6)

**Objetivo:** que `format_cards` dependa solo de sí mismo y de `format_topics`, el formato base de Moodle.

**Situación actual:**
- `format_grid` **no** está en `$plugin->dependencies`. La única dependencia declarada es `format_topics`.
- Pero el plugin incluye código para importar las imágenes de cursos que antes usaban `format_grid`:
  - consulta las tablas `format_grid_icon` y `format_grid_image`;
  - lee las áreas de archivos `format_grid/sectionimage` y `course/section/gridimage`.

Todo ese código se activa solo si `grid` está instalado. Aun así, conviene quitarlo:
- ata el plugin a la estructura interna de otro plugin, que ha cambiado entre versiones;
- es código que no se prueba;
- añade una opción al formulario del curso.

**Qué no se pierde:**
- Las imágenes que ya se importaron en algún curso siguen en `format_cards/image` y se siguen mostrando.
- La casilla `importgridimages` nunca se guardaba como opción del curso, así que **no hay datos que migrar** ni pasos de `db/upgrade.php`.

| # | Archivo | Cambio |
|---|---|---|
| G1 | `lib.php` | Eliminar el método `course_has_grid_images()` (líneas 774–806). |
| G2 | `lib.php` | En `create_edit_form_elements()`, quitar el bloque `if ($this->course_has_grid_images() && !$forsection) { … }` que añade la casilla `importgridimages`. Se **mantiene** el resto: el `hideIf` de `progressformat` según `showprogress`. Hay que actualizar el docblock, que hoy habla de grid. |
| G3 | `lib.php` | Eliminar el override completo de `update_course_format_options()` (líneas 520–649). Solo servía para la importación; sin él se usa directamente el de `format_topics`, que guarda las opciones igual. |
| G4 | `cli/update_course_format.php` | Quitar `$course->importgridimages = true;` y las dos líneas de ayuda que hablan de grid. El script sigue sirviendo para pasar cursos de cualquier formato a cards (`--course` y `--course-format` son genéricos). |
| G5 | `lang/en/format_cards.php` | Eliminar `editimage:imported`, `form:course:importgridimages` y `form:course:importgridimages_help`. Se mantiene `editimage:resizefailed`, que también lo usa `update_section_format_options()`. |
| G6 | `README.md` y `version.php` | Quitar la línea «Easily import images used in the grid format». La comparación con `format_grid` y `format_tiles` en la descripción puede quedarse. Subir `version` y `release`. |

**Qué se mantiene sin cambios:**
- `resize_card_image()`, que también la usa el formulario de sección (y que hay que corregir, ver E1).
- Las constantes, el resto de opciones del formato, la copia de seguridad y la restauración.
- La dependencia `'format_topics' => …` en `version.php`.

**Cómo comprobarlo después del cambio:**
1. `grep -rni grid` en el plugin solo debe encontrar la frase descriptiva del README.
2. `course/edit.php` de un curso cards: sin la casilla de importación, y `progressformat` sigue ocultándose cuando el progreso está oculto.
3. Guardar las opciones del curso: los valores se guardan igual que antes.
4. `cli/update_course_format.php --course=<id>` convierte el curso sin avisos.
5. Un curso con imágenes ya importadas las sigue mostrando.
6. Ejecutar de nuevo las pruebas de este informe.

Este cambio es independiente de los de compatibilidad (C1–C6) y de los errores (E1–E5). Se puede aplicar en la misma versión, porque no toca las mismas líneas, salvo el docblock de `create_edit_form_elements()`.

## 3. Análisis por función

Estado en 5.2:
- ✅ funciona.
- ⚠️ funciona con avisos o diferencias.
- ❌ no funciona.

### `lib.php` — clase `format_cards` (extiende `format_topics`)

| Función | Estado | Observación |
|---|---|---|
| `uses_indentation()` | ✅ | Igual que el núcleo. |
| `get_course_display()` | ✅ | Devuelve página múltiple en la portada y página única en edición; probado. |
| `set_forced_course_display()` | ✅ | Interno; lo usa `section::add_cm_data()` para la sección 0. |
| `course_format_options()` | ✅ | Las 10 opciones aparecen en `course/edit.php`. Oculta `coursedisplay`, que sigue existiendo en `format_topics` 5.2. |
| `section_format_options()` | ✅ | `showsummary`, `sectionbreak` y `sectionbreaktitle`. |
| `editsection_form()` | ✅ | `editcard_form` con el campo de imagen en `course/editsection.php`. |
| `update_section_format_options()` | ⚠️ | Guarda la imagen, pero no la redimensiona (E1). |
| `inplace_editable_update_section_name()` | ✅ | Renombrar el corte y la sección funciona por AJAX. Tiene una rama para 4.1 que sobra (L1). |
| `inplace_editable_render_section_break()` | ✅ | |
| `delete_section()` | ✅ | Borrar la sección por `formatactions` también borra su imagen. |
| `create_edit_form_elements()` | ✅ | Hay que quitar la casilla de importación de `format_grid` (G2); el `hideIf` se mantiene. |
| `update_course_format_options()` | ✅ | Solo existe para la importación de `format_grid`: se elimina (G3). |
| `get_format_option()` | ✅ | Valor por defecto del sitio, del curso y de la sección. |
| `get_default_section_name()` | ✅ | |
| `get_view_url()` | ⚠️ | Funciona. Para una subsección con `navigation` devuelve la página de la propia subsección; `format_topics` 5.x devuelve la de la sección padre con un ancla. Es intencional (las subsecciones se muestran como tarjetas), pero es una diferencia que hay que tener en cuenta. Tiene una rama < 4.4 (L1). |
| `get_sectionnum()` | ⚠️ | Funciona en 5.x porque llama al padre, pero la rama < 4.4 llama a `get_section_number()`, que ya no existe (L1). |
| `course_has_grid_images()` | ✅ | Se elimina (G1). |
| `course_has_card_images()` | ✅ | |
| `resize_card_image()` | ❌ | No redimensiona nunca (E1). |
| — | ❌ | Falta `delete_format_data()` (E3) y `duplicate_section()` no copia la imagen (E4). |

### `lib.php` — funciones globales

| Función | Estado | Observación |
|---|---|---|
| `format_cards_inplace_editable()` | ✅ | |
| `format_cards_pluginfile()` | ⚠️ | Funciona, pero sin comprobar el acceso (E5). |

### `format.php`, `editsectionbreak.php`, `locallib.php`, `cli/`

| Elemento | Estado | Observación |
|---|---|---|
| `format.php`: alias `topic` | ⚠️ | Aviso de redirección tras la salida (L5); igual en `format_topics`. |
| `format.php`: `marker` | ⚠️ | Llama a `course_set_marker()`, obsoleta, y duplica lo que ya hace `view.php` (C3). |
| `format.php`: render | ✅ | `set_sectionnum()` en 5.x. Las ramas para 4.x sobran (L1). |
| `editsectionbreak.php` (add y remove) | ✅ | Probado. Usa `require_login` y `moodle/course:update`. |
| `format_cards_tidy_orphaned_images()` | ❌ | Falla sin barra de progreso (E2). No la llama ningún código del plugin. |
| `cli/update_course_format.php` | ❌ → ✅ | El análisis inicial la daba por buena solo leyendo el código. Al ejecutarla (con G4) apareció el error E6: `--course-format` generaba SQL inválido. Ya está corregido. |

### Clases de salida (`classes/output`)

| Clase / método | Estado | Observación |
|---|---|---|
| `renderer::section_title()` / `section_title_without_link()` / `course_section_updated()` | ✅ | Los métodos padre existen y no están obsoletos en 5.2. |
| `content::export_for_template()` | ⚠️ | Funciona. Falta pasar `pagesectionid` y fijar siempre `sectionreturn` (C4). |
| `content::add_section_navigation()` | ✅ | Por defecto en Boost la navegación es «ninguna»; con otra opción usa la plantilla propia. |
| `content\section::export_for_template()` | ✅ | Tarjeta, resaltado, orientación y resumen recortado. |
| `content\section::show_as_card()` | ✅ | |
| `content\section::get_section_completion()` | ✅ | Progreso visible e incluye las actividades de las subsecciones. |
| `content\section::add_cm_data()` | ✅ | |
| `content\section::add_section_break()` | ✅ | |
| `content\delegatedsection` (11 métodos) | ✅ | Todos los métodos padre existen en 5.2. Página de subsección probada. |
| `content\cm::add_format_data()` | ✅ | Sangría. |
| `content\section\cmlist::export_for_template()` | ✅ | Agrupa subsecciones consecutivas. Usa `card-deck` (C6). |
| `content\section\header::export_for_template()` | ✅ | Imagen o patrón geométrico (`core_geopattern` existe en 5.2). Tiene el truco `controlmenu` (L2). |
| `content\section\header::get_course_colour()` / `get_section_images()` / `get_section_image()` | ✅ | |
| `content\section\sectionbreak` | ✅ | Extiende `core\output\inplace_editable`. |
| `content\sectionnavigation::export_for_template()` / `add_subsection_data()` / `get_sectioninfo_from_subsection()` | ✅ | Usa `sr-only` (C5). |

### Otras clases

| Clase | Estado | Observación |
|---|---|---|
| `courseformat\stateactions::section_highlight()` / `section_unhighlight()` | ⚠️ | Funcionan, pero con aviso de obsolescencia (C3). |
| `forms\editcard_form::definition()` | ✅ | `editsection_form` sigue existiendo en 5.2. |
| `section_break` (persistente) | ✅ | La tabla no tiene `timecreated` ni `usermodified`; el DML del núcleo ignora esas columnas y funciona. |
| `versionable_template` | ✅ | Sobra si solo se da soporte a 5.x (L1). |
| `privacy\provider` | ✅ | `null_provider`. |

### Copia de seguridad y restauración

| Elemento | Estado | Observación |
|---|---|---|
| `backup_format_cards_plugin::define_section_plugin_structure()` | ✅ | Probado: incluye las imágenes y los cortes. |
| `restore_format_cards_plugin` (`define_section_plugin_structure()`, `process_sectionbreak()`, `after_restore_section()`, `move_section_image()`) | ✅ | Restauración a un curso nuevo: imágenes en las secciones correctas, 0 archivos huérfanos, corte «Bloque B» en la sección 2, formato `cards`. |

### Plantillas y JS

| Archivo | Estado | Cambio |
|---|---|---|
| `availability.mustache` | ❌ | El popover no funciona (C2). |
| `content.mustache` | ⚠️ | `init()` sin `pageSectionId` (C4); `card-deck` (C6). |
| `section.mustache`, `section/card.mustache` | ✅ | `data-sectionreturnid` (L3). |
| `sectionnavigation.mustache`, `sectionselector.mustache`, `completion.mustache`, `section/break.mustache` | ⚠️ | `sr-only` (C5). |
| `section/add-break.mustache`, `delegatedsection.mustache` | ✅ | |
| `amd/src/cards.js` | ✅ | Solo evita que el clic en el candado abra la sección. Tras C2 debe seguir haciéndolo. |

## 4. Pruebas realizadas en Moodle 5.2

Usé un curso temporal en formato cards con:
- 4 secciones con nombre y resumen;
- una sección restringida por fecha;
- 2 subsecciones, una con actividad;
- finalización activada, con una actividad completada;
- una imagen de tarjeta;
- un corte de sección;
- una sección resaltada.

Al terminar borré el curso, su copia restaurada y la fila huérfana del corte. El curso 3 (MSTEAMS), que usa este formato, no se modificó.

| Prueba | Resultado |
|---|---|
| Carga de las 16 clases y comparación de cada método sobrescrito con el núcleo | Todas cargan; ningún método padre está obsoleto |
| Página del curso: tarjetas, progreso, candado, imagen, corte, resaltado | OK, sin avisos |
| Página de sección, sección con subsecciones y subsección | OK |
| `course/view.php?section=1` | OK |
| `course/view.php?topic=1` | Aviso de redirección (L5) |
| Modo edición, `editsection.php`, `course/edit.php`, ajustes de administración | OK |
| Añadir, renombrar (AJAX) y quitar un corte; renombrar una sección (AJAX) | OK |
| Resaltar y quitar el resaltado (`core_courseformat_update_course`) | Funciona; aviso de obsolescencia en 5.2 (C3) |
| `course/view.php?marker=3` | Avisos (C3) |
| `resize_card_image()` y guardar una imagen desde el formulario | No redimensiona (E1) |
| Borrar una sección con imagen | OK, la imagen se borra |
| Copia de seguridad y restauración a un curso nuevo | OK |
| `format_cards_tidy_orphaned_images()` | Error (E2) |
| Borrar el curso restaurado | El corte queda huérfano (E3) |

No se pudo comprobar:
- **Interacción en el navegador:** que el popover se abra tras C2, y el aspecto con `card-deck` y los estilos obsoletos en `themedesignermode`. La conclusión sobre C2 sale del código de `theme_boost/loader` y del HTML que generó la página.
- **Moodle 5.0 y 5.1:** solo hay un entorno 5.2. Revisé el código de esas ramas oficiales para las APIs recomendadas:
  - `pageSectionId` y Bootstrap 5 existen desde 5.0.
  - `set_marker()` y `remove_all_markers()` existen solo desde 5.2, por eso C3 tiene una alternativa para 5.0 y 5.1.
- **Importación de imágenes desde `format_grid`:** no está instalado. Con G1–G6 esa función desaparece y ya no hay nada que probar.
- **Temas distintos de Boost.**

## 5. Aplicación de los cambios (v1.6.0) y resultados

### Cómo quedó cada cambio

| Cambio | Aplicado | Detalle |
|---|---|---|
| C1, L6 | ✅ | `requires = 2025041400` (5.0), `supported = [500, 502]`, dependencia `format_topics => 2025041400`, `release = v1.6.0`. |
| C2 | ✅ | `data-bs-toggle`, `data-bs-content` y `data-bs-html` en `availability.mustache`. |
| C3 | ✅ | Nuevo `format_cards::set_course_marker()`. En 5.2 usa `formatactions::section()->set_marker()` y `remove_all_markers()`; en 5.0 y 5.1 vuelve a `course_set_marker()`. Lo usan `format.php` y `stateactions.php`. |
| C4 | ✅ | `content.mustache` pasa `sectionreturn` y `pageSectionId` a `init()` igual que el núcleo. En la página de una sección, `sectionreturn` vale el número de la sección. |
| C5 | ✅ | 8 `sr-only` → `visually-hidden`. |
| C6 | ✅ | `card-deck` → `format-cards-deck` (plantillas y 40 selectores de `styles.css`). Se añadió el margen de 15 px que daba BS4 a partir de 576 px, para que las tarjetas queden **en la misma posición y con el mismo tamaño** que antes. |
| E1 | ✅ | `resize_card_image()` redimensiona solo si la altura es mayor de 500 px (`FORMAT_CARDS_IMAGE_MAXHEIGHT`). Guarda PNG, borra el original y, si falla, lanza `editimage:resizefailed`. |
| E2 | ✅ | `$progress?->update(...)`. |
| E3 | ✅ | `delete_format_data()` borra los cortes del curso. |
| E4 | ✅ | `duplicate_section()` copia la imagen de la tarjeta a la sección nueva. |
| E5 | ✅ | `format_cards_pluginfile()`: solo contexto de curso y área `image`, `require_course_login()` y 404 si no hay archivo. |
| E6 | ✅ | SQL del CLI corregido. |
| L1 | ✅ | Sin comprobaciones de `$CFG->version` ni variables `moodle40x`. Se borró `classes/versionable_template.php`. |
| L2 | ➖ | Se conserva (ver L2). |
| L3 | ✅ | `data-sectionreturnnum`; sin `section-list` (ver L3). |
| L4 | ✅ | `#[\Override]` en los métodos sobrescritos (salvo constructores). |
| L5 | ➖ | Sin cambio (ver L5). |
| G1–G6 | ✅ | Sin código de `format_grid`; 3 cadenas menos en `en`, `es` y `es_co` (65 cada uno). |

### Pruebas: 5 rondas, cada una con un curso nuevo

En cada ronda se creó un curso temporal (como el de la sección 4, más navegación de secciones arriba y abajo) y se ejecutaron tres baterías. El resultado se comparó con una línea base tomada en Chrome con el código **original** sobre el mismo curso.

| Batería | Comprobaciones por ronda | Ronda 1 | Ronda 2 | Ronda 3 | Ronda 4 | Ronda 5 |
|---|---|---|---|---|---|---|
| CLI (APIs y funciones): C1, C3 ×3, E1 ×5, E2 ×2, E3, E4, E5, E6, G1–G5, L1, L4, renderizado del curso, de la sección y del modo edición, copia de seguridad y restauración | 28 | 28/28 | 28/28 | 28/28 | 28/28 | 28/28 |
| HTTP (páginas reales): curso, sección, subsección, C2, C4, C5, C6, L3, imagen con sesión, sin sesión, área incorrecta y archivo inexistente, modo edición, formularios, ajustes, cortes (añadir, renombrar, quitar), renombrar sección, resaltar y quitar el resaltado por AJAX, `marker=3` | 27 | 27/27 | 27/27 | 27/27 | 27/27 | 27/27 |
| Navegador (Chrome, 1280 px y 400 px) | 10 | 10/10 | 10/10 | 10/10 | 10/10 | 10/10 |

Total: **325 comprobaciones, 0 fallos.**

Comparación en el navegador, antes y después:

| | Original 1.5.1 | v1.6.0 |
|---|---|---|
| Posición y tamaño de las tarjetas (1280 px y 400 px) | línea base | idénticos |
| Clic en el candado | no abre nada | abre el popover con la restricción y no navega |
| Errores de JS o avisos de obsolescencia | 0 | 0 |

Otras comprobaciones:
- Registro de PHP durante las rondas: ningún aviso, ningún error 500 y ningún `course_set_marker` obsoleto. Los únicos `filenotfound` son los 404 que la prueba de E5 pide a propósito.
- Curso real 3 (MSTEAMS, formato cards), solo lectura: 4 tarjetas, sin mensajes de depuración ni errores de JS.
- Limpieza: 0 cursos de prueba, 0 cortes huérfanos y cachés purgadas.

Durante las pruebas aparecieron tres fallos, y los tres eran de los scripts de prueba, no del plugin:
- cuántas clases debía contar L4;
- buscar el curso restaurado por nombre corto;
- crear un curso `weeks` sin fecha de inicio.

### Pendiente o fuera de alcance

- **Numeración de los cortes:** se guardan por número de sección. Al mover o duplicar secciones, el corte se queda en el número, no en la sección. Este comportamiento ya existía en la versión original y no se cambió.
- **Moodle 5.0 y 5.1:** no hay entorno para probarlos. Las APIs usadas existen en esas ramas, y C3 tiene una alternativa para ellas.


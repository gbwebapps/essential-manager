<?php declare(strict_types = 1);

namespace Modules\Backend\Tasks\Config;

use CodeIgniter\Config\BaseConfig;

/** Percorsi delle viste CRUD e dei partial condivisi del modulo Tasks. */
class Views extends BaseConfig
{
    public const CURRENT_STYLE_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\common\\currentStylePartial';
    public const CURRENT_META_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\common\\currentMetaPartial';
    public const CURRENT_LINKS_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\common\\currentLinksPartial';
    public const ATTACHMENTS_META_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\common\\attachmentsMetaPartial';
    public const SHOW_ALL_VIEW = 'Modules\\Backend\\Tasks\\Views\\showAllView';
    public const ADD_VIEW = 'Modules\\Backend\\Tasks\\Views\\addView';
    public const EDIT_VIEW = 'Modules\\Backend\\Tasks\\Views\\editView';
    public const SHOW_VIEW = 'Modules\\Backend\\Tasks\\Views\\showView';
    public const SHOW_ALL_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\showAll\\showAllPartial';
    public const ADD_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\add\\addPartial';
    public const EDIT_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\edit\\editPartial';
    public const EDIT_GENERAL_DATA_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\edit\\generalDataPartial';
    public const SHOW_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\show\\showPartial';
    public const SHOW_GENERAL_DATA_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\show\\generalDataPartial';
    public const META_DATA_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\common\\metaDataPartial';
    public const TITLE_FIELD_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\common\\titleFieldPartial';
    public const DESCRIPTION_FIELD_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\common\\descriptionFieldPartial';
    public const STATUS_FIELD_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\common\\statusFieldPartial';
    public const OWNER_FIELD_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\common\\ownerFieldPartial';
    public const NOTES_EDITOR_FIELD_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\common\\notesEditorFieldPartial';
    public const EDITOR_ACTIONS_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\common\\editorActionsPartial';
    public const BODY_STYLE_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\common\\bodyStylePartial';
    public const DRAFT_ACTIONS_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\common\\draftActionsPartial';
    public const GENERAL_FIELDS_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\common\\generalFieldsPartial';
    public const FORM_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\common\\taskFormPartial';
    public const STEP_DRAG_HANDLE_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\common\\stepDragHandlePartial';
    public const EDITOR_SECTIONS_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\common\\editorSectionsPartial';
    public const STEPS_EDITOR_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\common\\stepsEditorPartial';
    public const STEP_MODAL_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\common\\stepModalPartial';
    public const EDITOR_STEP_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\common\\editorStepPartial';
    public const SECTION_STYLE_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\common\\sectionStylePartial';
    public const STEPS_STYLE_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\common\\stepsStylePartial';
    public const STEPS_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\common\\stepsPartial';
    public const NOTES_PANEL_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\common\\notesPanelPartial';
    public const NOTES_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\common\\noteItemsPartial';
    public const NOTE_MODAL_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\common\\noteModalPartial';
    public const FORM_FIELDS_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\common\\formFieldsPartial';
    public const DETAIL_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\common\\detailPartial';
    public const PROGRESS_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\common\\progressPartial';
    public const OVERVIEW_STYLE_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\common\\overviewStylePartial';
    public const OVERVIEW_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\common\\overviewPartial';
    public const ACTION_LINKS_STYLE_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\common\\actionLinksStylePartial';
    public const MODAL_NOTE_GROUP_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\common\\modalNoteGroupPartial';
    public const MODAL_NOTES_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\common\\modalNotesPartial';
    public const MODAL_EDITOR_STYLE_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\common\\modalEditorStylePartial';
    public const STATUS_PARTIAL = 'Modules\\Backend\\Tasks\\Views\\partials\\common\\statusPartial';
}

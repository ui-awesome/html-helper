<?php

declare(strict_types=1);

namespace UIAwesome\Html\Helper\Benchmarks\Support;

/**
 * String-backed enum of the ARIA roles, the largest allow-list that attribute packages validate against.
 */
enum Role: string
{
    /**
     * The `alert` role.
     */
    case ALERT = 'alert';

    /**
     * The `alertdialog` role.
     */
    case ALERTDIALOG = 'alertdialog';

    /**
     * The `application` role.
     */
    case APPLICATION = 'application';

    /**
     * The `article` role.
     */
    case ARTICLE = 'article';

    /**
     * The `associationlist` role.
     */
    case ASSOCIATIONLIST = 'associationlist';

    /**
     * The `associationlistitemkey` role.
     */
    case ASSOCIATIONLISTITEMKEY = 'associationlistitemkey';

    /**
     * The `associationlistitemvalue` role.
     */
    case ASSOCIATIONLISTITEMVALUE = 'associationlistitemvalue';

    /**
     * The `banner` role.
     */
    case BANNER = 'banner';

    /**
     * The `blockquote` role.
     */
    case BLOCKQUOTE = 'blockquote';

    /**
     * The `button` role.
     */
    case BUTTON = 'button';

    /**
     * The `caption` role.
     */
    case CAPTION = 'caption';

    /**
     * The `cell` role.
     */
    case CELL = 'cell';

    /**
     * The `checkbox` role.
     */
    case CHECKBOX = 'checkbox';

    /**
     * The `code` role.
     */
    case CODE = 'code';

    /**
     * The `columnheader` role.
     */
    case COLUMNHEADER = 'columnheader';

    /**
     * The `combobox` role.
     */
    case COMBOBOX = 'combobox';

    /**
     * The `command` role.
     */
    case COMMAND = 'command';

    /**
     * The `comment` role.
     */
    case COMMENT = 'comment';

    /**
     * The `complementary` role.
     */
    case COMPLEMENTARY = 'complementary';

    /**
     * The `composite` role.
     */
    case COMPOSITE = 'composite';

    /**
     * The `contentinfo` role.
     */
    case CONTENTINFO = 'contentinfo';

    /**
     * The `definition` role.
     */
    case DEFINITION = 'definition';

    /**
     * The `deletion` role.
     */
    case DELETION = 'deletion';

    /**
     * The `dialog` role.
     */
    case DIALOG = 'dialog';

    /**
     * The `directory` role.
     */
    case DIRECTORY = 'directory';

    /**
     * The `document` role.
     */
    case DOCUMENT = 'document';

    /**
     * The `emphasis` role.
     */
    case EMPHASIS = 'emphasis';

    /**
     * The `feed` role.
     */
    case FEED = 'feed';

    /**
     * The `figure` role.
     */
    case FIGURE = 'figure';

    /**
     * The `form` role.
     */
    case FORM = 'form';

    /**
     * The `generic` role.
     */
    case GENERIC = 'generic';

    /**
     * The `grid` role.
     */
    case GRID = 'grid';

    /**
     * The `gridcell` role.
     */
    case GRIDCELL = 'gridcell';

    /**
     * The `group` role.
     */
    case GROUP = 'group';

    /**
     * The `heading` role.
     */
    case HEADING = 'heading';

    /**
     * The `img` role.
     */
    case IMG = 'img';

    /**
     * The `input` role.
     */
    case INPUT = 'input';

    /**
     * The `insertion` role.
     */
    case INSERTION = 'insertion';

    /**
     * The `landmark` role.
     */
    case LANDMARK = 'landmark';

    /**
     * The `link` role.
     */
    case LINK = 'link';

    /**
     * The `list` role.
     */
    case LIST = 'list';

    /**
     * The `listbox` role.
     */
    case LISTBOX = 'listbox';

    /**
     * The `listitem` role.
     */
    case LISTITEM = 'listitem';

    /**
     * The `log` role.
     */
    case LOG = 'log';

    /**
     * The `main` role.
     */
    case MAIN = 'main';

    /**
     * The `mark` role.
     */
    case MARK = 'mark';

    /**
     * The `marquee` role.
     */
    case MARQUEE = 'marquee';

    /**
     * The `math` role.
     */
    case MATH = 'math';

    /**
     * The `menu` role.
     */
    case MENU = 'menu';

    /**
     * The `menubar` role.
     */
    case MENUBAR = 'menubar';

    /**
     * The `menuitem` role.
     */
    case MENUITEM = 'menuitem';

    /**
     * The `menuitemcheckbox` role.
     */
    case MENUITEMCHECKBOX = 'menuitemcheckbox';

    /**
     * The `menuitemradio` role.
     */
    case MENUITEMRADIO = 'menuitemradio';

    /**
     * The `meter` role.
     */
    case METER = 'meter';

    /**
     * The `navigation` role.
     */
    case NAVIGATION = 'navigation';

    /**
     * The `none` role.
     */
    case NONE = 'none';

    /**
     * The `note` role.
     */
    case NOTE = 'note';

    /**
     * The `option` role.
     */
    case OPTION = 'option';

    /**
     * The `paragraph` role.
     */
    case PARAGRAPH = 'paragraph';

    /**
     * The `presentation` role.
     */
    case PRESENTATION = 'presentation';

    /**
     * The `progressbar` role.
     */
    case PROGRESSBAR = 'progressbar';

    /**
     * The `radio` role.
     */
    case RADIO = 'radio';

    /**
     * The `radiogroup` role.
     */
    case RADIOGROUP = 'radiogroup';

    /**
     * The `range` role.
     */
    case RANGE = 'range';

    /**
     * The `region` role.
     */
    case REGION = 'region';

    /**
     * The `roletype` role.
     */
    case ROLETYPE = 'roletype';

    /**
     * The `row` role.
     */
    case ROW = 'row';

    /**
     * The `rowgroup` role.
     */
    case ROWGROUP = 'rowgroup';

    /**
     * The `rowheader` role.
     */
    case ROWHEADER = 'rowheader';

    /**
     * The `scrollbar` role.
     */
    case SCROLLBAR = 'scrollbar';

    /**
     * The `search` role.
     */
    case SEARCH = 'search';

    /**
     * The `searchbox` role.
     */
    case SEARCHBOX = 'searchbox';

    /**
     * The `section` role.
     */
    case SECTION = 'section';

    /**
     * The `sectionhead` role.
     */
    case SECTIONHEAD = 'sectionhead';

    /**
     * The `select` role.
     */
    case SELECT = 'select';

    /**
     * The `separator` role.
     */
    case SEPARATOR = 'separator';

    /**
     * The `slider` role.
     */
    case SLIDER = 'slider';

    /**
     * The `spinbutton` role.
     */
    case SPINBUTTON = 'spinbutton';

    /**
     * The `status` role.
     */
    case STATUS = 'status';

    /**
     * The `strong` role.
     */
    case STRONG = 'strong';

    /**
     * The `structure` role.
     */
    case STRUCTURE = 'structure';

    /**
     * The `subscript` role.
     */
    case SUBSCRIPT = 'subscript';

    /**
     * The `suggestion` role.
     */
    case SUGGESTION = 'suggestion';

    /**
     * The `superscript` role.
     */
    case SUPERSCRIPT = 'superscript';

    /**
     * The `switch` role.
     */
    case SWITCH = 'switch';

    /**
     * The `tab` role.
     */
    case TAB = 'tab';

    /**
     * The `tablist` role.
     */
    case TABLIST = 'tablist';

    /**
     * The `tabpanel` role.
     */
    case TABPANEL = 'tabpanel';

    /**
     * The `term` role.
     */
    case TERM = 'term';

    /**
     * The `textbox` role.
     */
    case TEXTBOX = 'textbox';

    /**
     * The `time` role.
     */
    case TIME = 'time';

    /**
     * The `timer` role.
     */
    case TIMER = 'timer';

    /**
     * The `toolbar` role.
     */
    case TOOLBAR = 'toolbar';

    /**
     * The `tooltip` role.
     */
    case TOOLTIP = 'tooltip';

    /**
     * The `tree` role.
     */
    case TREE = 'tree';

    /**
     * The `treegrid` role.
     */
    case TREEGRID = 'treegrid';

    /**
     * The `treeitem` role.
     */
    case TREEITEM = 'treeitem';

    /**
     * The `widget` role.
     */
    case WIDGET = 'widget';

    /**
     * The `window` role.
     */
    case WINDOW = 'window';
}

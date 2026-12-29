<?php

namespace app\admin\service\curd;

use app\admin\service\curd\exceptions\TableException;
use app\admin\service\tool\CommonTool;
use Exception;
use think\exception\FileException;
use think\facade\Db;

class BuildCurd
{

    protected string $dir;

    protected string $rootDir;

    protected string $DS = DIRECTORY_SEPARATOR;

    protected mixed $dbName;

    protected mixed $tablePrefix = 'ea';

    protected string $table;

    protected string $tableComment;

    protected array $tableColumns;

    protected string $fields;

    protected bool $delete = false;

    protected bool $force = false;

    protected array $relationArray = [];

    protected string $controllerUrl;

    protected string $controllerFilename;

    protected string $controllerName;

    protected string $controllerNamespace;

    protected string $viewFilename;

    protected string $jsFilename;

    protected string $modelFilename;

    protected string $modelName;

    protected array $checkboxFieldSuffix = ['checkbox'];

    protected array $radioFieldSuffix = ['radio'];

    protected array $selectFieldSuffix = ['select'];

    protected array $imageFieldSuffix = ['image', 'logo', 'photo', 'icon'];

    protected array $imagesFieldSuffix = ['images', 'photos', 'icons'];

    protected array $fileFieldSuffix = ['file'];

    protected array $filesFieldSuffix = ['files'];

    protected array $dateFieldSuffix = ['date', 'time'];

    protected array $datetimeFieldSuffix = ['datetime'];

    protected array $switchFields = [];

    protected array $selectFields = ['select'];

    protected array $radioFields = ['radio'];

    protected array $checkboxFields = ['checkbox'];

    protected array $editorFields = [];

    protected array $sortFields = [];

    protected array $ignoreFields = ['update_time', 'delete_time'];

    protected array $foreignKeyFields = [];

    protected array $fileList = [];

    protected array $formTypeArray = ['text', 'image', 'images', 'file', 'files', 'select', 'switch', 'date', 'editor', 'textarea', 'checkbox', 'radio'];

    public function __construct()
    {
        $this->tablePrefix = config('database.connections.mysql.prefix');
        $this->dbName      = config('database.connections.mysql.database');
        $this->dir         = __DIR__;
        $this->rootDir     = root_path();
        return $this;
    }

    public function setTablePrefix($prefix): static
    {
        $this->tablePrefix = $prefix;
        return $this;
    }

    public function setTable($table): static
    {
        $this->table = $table;
        try {

            $columns = Db::query("SHOW FULL COLUMNS FROM {$this->tablePrefix}{$this->table}");
            foreach ($columns as $vo) {
                $colum = [
                    'type'     => $vo['Type'],
                    'comment'  => !empty($vo['Comment']) ? $vo['Comment'] : $vo['Field'],
                    'required' => $vo['Null'] == "NO",
                    'default'  => $vo['Default'],
                ];

                $this->buildColum($colum);

                $this->tableColumns[$vo['Field']] = $colum;

                if ($vo['Field'] == 'delete_time') {
                    $this->delete = true;
                }
            }
            $this->tableComment = $this->table;
        } catch (Exception $e) {
            throw new TableException($e->getMessage());
        }

        $nodeArray = explode('_', $this->table);
        if (count($nodeArray) == 1) {
            $this->controllerFilename = ucfirst($nodeArray[0]);
        } else {
            foreach ($nodeArray as $k => $v) {
                if ($k == 0) {
                    $this->controllerFilename = "{$v}{$this->DS}";
                } else {
                    $this->controllerFilename .= ucfirst($v);
                }
            }
        }

        $this->modelFilename = ucfirst(CommonTool::lineToHump($this->table));

        $this->buildViewJsUrl();

        $this->buildStructure();

        return $this;
    }

    public function setRelation($relationTable, $foreignKey, $primaryKey = null, $modelFilename = null, array $onlyShowFields = [], $bindSelectField = null): static
    {
        if (!isset($this->tableColumns[$foreignKey])) {
            throw new TableException("主表不存在外键字段：{$foreignKey}");
        }
        if (!empty($modelFilename)) {
            $modelFilename = str_replace('/', $this->DS, $modelFilename);
        }
        try {
            $columns       = Db::query("SHOW FULL COLUMNS FROM {$this->tablePrefix}{$relationTable}");
            $formatColumns = [];
            $delete        = false;
            if (!empty($bindSelectField) && !in_array($bindSelectField, array_column($columns, 'Field'))) {
                throw new TableException("关联表{$relationTable}不存在该字段: {$bindSelectField}");
            }
            $onlyFields = [];
            foreach ($columns as $vo) {
                if (empty($primaryKey) && $vo['Key'] == 'PRI') {
                    $primaryKey = $vo['Field'];
                }
                if (!empty($onlyShowFields) && !in_array($vo['Field'], $onlyShowFields)) {
                    continue;
                }
                if (!empty($onlyShowFields)) $onlyFields[] = $vo['Field'];
                $colum = [
                    'type'    => $vo['Type'],
                    'comment' => $vo['Comment'],
                    'default' => $vo['Default'],
                ];

                $this->buildColum($colum);

                $formatColumns[$vo['Field']] = $colum;
                if ($vo['Field'] == 'delete_time') {
                    $delete = true;
                }
            }

            $modelFilename = empty($modelFilename) ? ucfirst(CommonTool::lineToHump($relationTable)) : $modelFilename;
            $modelArray    = explode($this->DS, $modelFilename);
            $modelName     = array_pop($modelArray);

            $relation = [
                'modelFilename'   => $modelFilename,
                'modelName'       => $modelName,
                'foreignKey'      => $foreignKey,
                'primaryKey'      => $primaryKey,
                'bindSelectField' => $bindSelectField,
                'delete'          => $delete,
                'tableColumns'    => $formatColumns,
                'onlyFields'      => $onlyFields,
            ];
            if (!empty($bindSelectField)) {
                $relationArray                                      = explode('\\', $modelFilename);
                $this->tableColumns[$foreignKey]['bindSelectField'] = $bindSelectField;
                $this->tableColumns[$foreignKey]['bindRelation']    = lcfirst(end($relationArray)) . ucfirst($bindSelectField);
            }
            $this->relationArray[$relationTable] = $relation;
            $this->selectFields[]                = $foreignKey;
        } catch (Exception $e) {
            throw new TableException($e->getMessage());
        }
        return $this;
    }

    public function setControllerFilename($controllerFilename): static
    {
        $this->controllerFilename = str_replace('/', $this->DS, $controllerFilename);
        $this->buildViewJsUrl();
        return $this;
    }

    public function setModelFilename($modelFilename): static
    {
        $this->modelFilename = str_replace('/', $this->DS, $modelFilename);
        $this->buildViewJsUrl();
        return $this;
    }

    public function setFields($fields): static
    {
        $this->fields = $fields;
        return $this;
    }

    public function setDelete($delete): static
    {
        $this->delete = $delete;
        return $this;
    }

    public function setForce($force): static
    {
        $this->force = $force;
        return $this;
    }

    public function setCheckboxFieldSuffix($array, $replace = false): static
    {
        $this->checkboxFieldSuffix = $replace ? $array : array_merge($this->checkboxFieldSuffix, $array);
        return $this;
    }

    public function setRadioFieldSuffix($array, $replace = false): static
    {
        $this->radioFieldSuffix = $replace ? $array : array_merge($this->radioFieldSuffix, $array);
        return $this;
    }

    public function setImageFieldSuffix($array, $replace = false): static
    {
        $this->imageFieldSuffix = $replace ? $array : array_merge($this->imageFieldSuffix, $array);
        return $this;
    }

    public function setImagesFieldSuffix($array, $replace = false): static
    {
        $this->imagesFieldSuffix = $replace ? $array : array_merge($this->imagesFieldSuffix, $array);
        return $this;
    }

    public function setFileFieldSuffix($array, $replace = false): static
    {
        $this->fileFieldSuffix = $replace ? $array : array_merge($this->fileFieldSuffix, $array);
        return $this;
    }

    public function setFilesFieldSuffix($array, $replace = false): static
    {
        $this->filesFieldSuffix = $replace ? $array : array_merge($this->filesFieldSuffix, $array);
        return $this;
    }

    public function setDateFieldSuffix($array, $replace = false): static
    {
        $this->dateFieldSuffix = $replace ? $array : array_merge($this->dateFieldSuffix, $array);
        return $this;
    }

    public function setDatetimeFieldSuffix($array, $replace = false): static
    {
        $this->datetimeFieldSuffix = $replace ? $array : array_merge($this->datetimeFieldSuffix, $array);
        return $this;
    }

    public function setSwitchFields($array, $replace = false): static
    {
        $this->switchFields = $replace ? $array : array_merge($this->switchFields, $array);
        return $this;
    }

    public function setSelectFields($array, $replace = false): static
    {
        $this->selectFields = $replace ? $array : array_merge($this->selectFields, $array);
        return $this;
    }

    public function setSortFields($array, $replace = false): static
    {
        $this->sortFields = $replace ? $array : array_merge($this->sortFields, $array);
        return $this;
    }

    public function setIgnoreFields($array, $replace = false): static
    {
        $this->ignoreFields = $replace ? $array : array_merge($this->ignoreFields, $array);
        return $this;
    }

    public function setEditorFields($array, $replace = false): static
    {
        $this->editorFields = $replace ? $array : array_merge($this->editorFields, $array);
        return $this;
    }

    public function getFileList(): array
    {
        return $this->fileList;
    }

    protected function buildViewJsUrl(): static
    {
        $nodeArray   = explode($this->DS, $this->controllerFilename);
        $formatArray = [];
        foreach ($nodeArray as $vo) {
            $formatArray[] = CommonTool::humpToLine(lcfirst($vo));
        }
        $this->controllerUrl = implode('.', $formatArray);
        $this->viewFilename  = implode($this->DS, $formatArray);
        $this->jsFilename    = $this->viewFilename;

        $namespaceArray            = $nodeArray;
        $this->controllerName      = array_pop($namespaceArray);
        $namespaceSuffix           = implode('\\', $namespaceArray);
        $this->controllerNamespace = empty($namespaceSuffix) ? "app\admin\controller" : "app\admin\controller\\{$namespaceSuffix}";

        $modelArray = explode($this->DS, $this->modelFilename);

        $this->modelName = array_pop($modelArray);

        return $this;
    }

    protected function buildStructure(): static
    {
        foreach ($this->tableColumns as $key => $val) {

            if ($key == 'sort') {
                $this->sortFields[] = $key;
            }

            if (in_array($key, ['describe', 'content', 'details'])) {
                $this->editorFields[] = $key;
            }
        }
        return $this;
    }

    protected function buildRequiredHtml($require): string
    {
        return $require ? 'lay-verify="required"' : "";
    }

    protected function buildColum(&$colum): array
    {

        $string = $colum['comment'];

        $colum['define'] = json_encode([1 => '系统自动生成A', 2 => '请自行修改B'], JSON_UNESCAPED_UNICODE);

        preg_match('/{[\s\S]*?}/i', $string, $formTypeMatch);
        if (!empty($formTypeMatch) && isset($formTypeMatch[0])) {
            $colum['comment'] = str_replace($formTypeMatch[0], '', $colum['comment']);
            $formType         = trim(str_replace('}', '', str_replace('{', '', $formTypeMatch[0])));
            $_formType        = $this->checkCommentFormType($formType);
            if ($_formType) {
                $colum['formType'] = $_formType;
            }
        }

        preg_match('/\([\s\S]*?\)/i', $string, $defineMatch);
        if (!empty($formTypeMatch) && isset($defineMatch[0])) {
            $colum['comment'] = str_replace($defineMatch[0], '', $colum['comment']);
            if (isset($colum['formType']) && in_array($colum['formType'], ['images', 'files', 'select', 'switch', 'radio', 'checkbox', 'date'])) {
                $define = str_replace(')', '', str_replace('(', '', $defineMatch[0]));
                if (in_array($colum['formType'], ['select', 'switch', 'radio', 'checkbox'])) {
                    $formatDefine = [];
                    $explodeArray = explode(',', $define);
                    foreach ($explodeArray as $vo) {
                        $voExplodeArray = explode(':', $vo);
                        if (count($voExplodeArray) == 2) {
                            $formatDefine[trim($voExplodeArray[0])] = trim($voExplodeArray[1]);
                        }
                    }
                    !empty($formatDefine) && $colum['define'] = $formatDefine;
                } else {
                    $colum['define'] = $define;
                }
            }
        }

        $colum['comment'] = trim($colum['comment']);

        return $colum;
    }

    protected function buildSelectController($field): mixed
    {
        $field      = CommonTool::lineToHump(ucfirst($field));
        $name       = "get{$field}List";
        $selectCode = CommonTool::replaceTemplate(
            $this->getTemplate("controller{$this->DS}select"),
            [
                'name' => $name,
            ]
        );
        return $selectCode;
    }

    protected function buildSelectModel($field, $array): mixed
    {
        $field  = CommonTool::lineToHump(ucfirst($field));
        $name   = "get{$field}List";
        $values = '[';
        foreach ($array as $k => $v) {
            $values .= "'{$k}'=>'{$v}',";
        }
        $values     .= ']';
        $selectCode = CommonTool::replaceTemplate(
            $this->getTemplate("model{$this->DS}select"),
            [
                'name'   => $name,
                'values' => $values,
            ]
        );
        return $selectCode;
    }

    protected function buildRelationSelectModel($relation, $field): mixed
    {
        $relationArray = explode('\\', $relation);
        $name          = end($relationArray);
        $name          = "get{$name}List";
        $selectCode    = CommonTool::replaceTemplate(
            $this->getTemplate("model{$this->DS}relationSelect"),
            [
                'name'     => "notes['$field']",
                'relation' => $relation,
                'values'   => $field,
            ]
        );
        return $selectCode;
    }

    protected function buildOptionView($field, string $select = '')
    {

        return CommonTool::replaceTemplate(
            $this->getTemplate("view{$this->DS}module{$this->DS}option"),
            [
                'name'   => "notes['$field']",
                'select' => $select,
            ]
        );
    }

    protected function buildRadioView($field, string $select = ''): mixed
    {

        return CommonTool::replaceTemplate(
            $this->getTemplate("view{$this->DS}module{$this->DS}radioInput"),
            [
                'field'  => $field,
                'name'   => "notes['$field']",
                'select' => $select,
            ]
        );
    }

    protected function buildCheckboxView($field, string $select = ''): mixed
    {

        return CommonTool::replaceTemplate(
            $this->getTemplate("view{$this->DS}module{$this->DS}checkboxInput"),
            [
                'field'  => $field,
                'name'   => "notes['$field']",
                'select' => $select,
            ]
        );
    }

    public function render(): static
    {

        $this->renderData();

        $this->renderController();

        $this->renderModel();

        $this->renderView();

        $this->renderJs();

        return $this;
    }

    protected function renderData(): static
    {

        foreach ($this->tableColumns as $field => $val) {

            if (in_array($field, $this->ignoreFields)) {
                unset($this->tableColumns[$field]);
                continue;
            }

            $this->tableColumns[$field]['formType'] = $this->tableColumns[$field]['formType'] ?? 'text';

            if ($this->checkContain($field, $this->imageFieldSuffix)) {
                $this->tableColumns[$field]['formType'] = 'image';
                continue;
            }
            if ($this->checkContain($field, $this->imagesFieldSuffix)) {
                $this->tableColumns[$field]['formType'] = 'images';
                continue;
            }

            if ($this->checkContain($field, $this->fileFieldSuffix)) {
                $this->tableColumns[$field]['formType'] = 'file';
                continue;
            }
            if ($this->checkContain($field, $this->filesFieldSuffix)) {
                $this->tableColumns[$field]['formType'] = 'files';
                continue;
            }

            if ($this->checkContain($field, $this->dateFieldSuffix)) {
                $this->tableColumns[$field]['formType'] = 'date';
                continue;
            }

            if ($this->checkContain($field, $this->datetimeFieldSuffix)) {
                $this->tableColumns[$field]['formType'] = 'datetime';
                continue;
            }

            if (in_array($field, $this->radioFields) || $this->checkContain($field, $this->radioFieldSuffix)) {
                $this->tableColumns[$field]['formType'] = 'radio';
                continue;
            }

            if (in_array($field, $this->checkboxFields) || $this->checkContain($field, $this->checkboxFieldSuffix)) {
                $this->tableColumns[$field]['formType'] = 'checkbox';
                continue;
            }

            if (in_array($field, $this->switchFields)) {
                $this->tableColumns[$field]['formType'] = 'switch';
                continue;
            }

            if (in_array($field, $this->editorFields) || in_array($val['type'], ['text', 'tinytext', 'mediumtext', 'longtext'])) {
                $this->tableColumns[$field]['formType'] = 'editor';
                continue;
            }

            if (in_array($field, $this->sortFields)) {
                $this->tableColumns[$field]['formType'] = 'sort';
                continue;
            }

            if (in_array($field, $this->selectFields)) {
                $this->tableColumns[$field]['formType'] = 'select';
                continue;
            }
        }

        foreach ($this->relationArray as $table => $tableVal) {
            foreach ($tableVal['tableColumns'] as $field => $val) {

                if (in_array($field, $this->ignoreFields)) {
                    unset($this->relationArray[$table]['tableColumns'][$field]);
                    continue;
                }

                if (isset($this->relationArray[$table]['tableColumns'][$field]['formType'])) {
                    continue;
                }

                if ($this->checkContain($field, $this->imageFieldSuffix)) {
                    $this->relationArray[$table]['tableColumns'][$field]['formType'] = 'image';
                    continue;
                }
                if ($this->checkContain($field, $this->imagesFieldSuffix)) {
                    $this->relationArray[$table]['tableColumns'][$field]['formType'] = 'images';
                    continue;
                }

                if ($this->checkContain($field, $this->fileFieldSuffix)) {
                    $this->relationArray[$table]['tableColumns'][$field]['formType'] = 'file';
                    continue;
                }
                if ($this->checkContain($field, $this->filesFieldSuffix)) {
                    $this->relationArray[$table]['tableColumns'][$field]['formType'] = 'files';
                    continue;
                }

                if ($this->checkContain($field, $this->dateFieldSuffix)) {
                    $this->relationArray[$table]['tableColumns'][$field]['formType'] = 'date';
                    continue;
                }

                if (in_array($field, $this->switchFields)) {
                    $this->relationArray[$table]['tableColumns'][$field]['formType'] = 'switch';
                    continue;
                }

                if (in_array($field, $this->editorFields) || in_array($val['type'], ['text', 'tinytext', 'mediumtext', 'longtext'])) {
                    $this->relationArray[$table]['tableColumns'][$field]['formType'] = 'editor';
                    continue;
                }

                if (in_array($field, $this->sortFields)) {
                    $this->relationArray[$table]['tableColumns'][$field]['formType'] = 'sort';
                    continue;
                }

                if (in_array($field, $this->selectFields)) {
                    $this->relationArray[$table]['tableColumns'][$field]['formType'] = 'select';
                    continue;
                }

                $this->relationArray[$table]['tableColumns'][$field]['formType'] = 'text';
            }
        }

        return $this;
    }

    protected function renderController(): static
    {
        $controllerFile    = "{$this->rootDir}app{$this->DS}admin{$this->DS}controller{$this->DS}{$this->controllerFilename}.php";
        $constructRelation = '';
        if (empty($this->relationArray)) {
            $controllerIndexMethod = '';
        } else {
            $relationCode = '';
            foreach ($this->relationArray as $key => $val) {
                $relation     = CommonTool::lineToHump($key);
                $relationCode = "withJoin('{$relation}', 'LEFT')";
                if (!empty($val['bindSelectField']) && !empty($val['primaryKey'])) {
                    $constructRelation = '$notes["' . lcfirst($val['foreignKey']) . '"] = \app\admin\model\\' . $val['modelFilename'] . '::column("' . $val['bindSelectField'] . '", "' . $val['primaryKey'] . '");';
                }
            }
            $controllerIndexMethod = CommonTool::replaceTemplate(
                $this->getTemplate("controller{$this->DS}indexMethod"),
                [
                    'relationIndexMethod' => $relationCode,
                ]
            );
        }
        $selectList = '';

        $modelFilenameExtend = str_replace($this->DS, '\\', $this->modelFilename);

        $controllerValue                 = CommonTool::replaceTemplate(
            $this->getTemplate("controller{$this->DS}controller"),
            [
                'controllerName'       => $this->controllerName,
                'controllerNamespace'  => $this->controllerNamespace,
                'controllerAnnotation' => $this->tableComment,
                'modelFilename'        => "\app\admin\model\\{$modelFilenameExtend}",
                'indexMethod'          => $controllerIndexMethod,
                'selectList'           => $selectList,
                'constructRelation'    => $constructRelation,
            ]
        );
        $this->fileList[$controllerFile] = $controllerValue;
        return $this;
    }

    protected function renderModel(): static
    {
         
        $modelFile    = "{$this->rootDir}app{$this->DS}admin{$this->DS}model{$this->DS}{$this->modelFilename}.php";
        $relationList = '';
        if (!empty($this->relationArray)) {
            foreach ($this->relationArray as $key => $val) {
                $relation     = CommonTool::lineToHump($key);
                $relationCode = CommonTool::replaceTemplate(
                    $this->getTemplate("model{$this->DS}relation"),
                    [
                        'relationMethod' => $relation,
                        'relationModel'  => "{$val['modelFilename']}::class",
                        'foreignKey'     => $val['foreignKey'],
                        'primaryKey'     => $val['primaryKey'],
                        'relationFields' => empty($val['onlyFields']) ? "" : "->field('{$val['primaryKey']}," . implode(',', $val['onlyFields']) . "')",
                    ]);
                $relationList .= $relationCode;
            }
        }

        $selectList = '';
        foreach ($this->relationArray as $relation) {
            if (!empty($relation['bindSelectField'])) {
                $selectList .= $this->buildRelationSelectModel($relation['modelFilename'], $relation['bindSelectField']);
            }
        }
        $selectArrays = [];
        foreach ($this->tableColumns as $field => $val) {
            if (isset($val['formType']) && in_array($val['formType'], ['select', 'switch', 'radio', 'checkbox']) && isset($val['define'])) {
                $selectArrays += [$field => is_array($val['define']) ? $val['define'] : json_decode($val['define'], true)];
            }
        }
        $extendNamespaceArray = explode($this->DS, $this->modelFilename);
        $extendNamespace      = null;
        if (count($extendNamespaceArray) > 1) {
            array_pop($extendNamespaceArray);
            $extendNamespace = '\\' . implode('\\', $extendNamespaceArray);
        }
        $modelValue = CommonTool::replaceTemplate(
            $this->getTemplate("model{$this->DS}model"),
            [
                'modelName'      => $this->modelName,
                'modelNamespace' => "app\admin\model{$extendNamespace}",
                'prefix_table'   => $this->tablePrefix == config('database.connections.mysql.prefix') ? "" : $this->tablePrefix . $this->table,
                'table'          => $this->table,
                'deleteTime'     => $this->delete ? '"delete_time"' : 'false',
                'relationList'   => $relationList,
                 
                'selectArrays'   => CommonTool::replaceArrayString(var_export($selectArrays, true)),
            ]
        );

        $this->fileList[$modelFile] = $modelValue;

        foreach ($this->relationArray as $key => $val) {
            $relationModelFile = "{$this->rootDir}app{$this->DS}admin{$this->DS}model{$this->DS}{$val['modelFilename']}.php";

            $relationModelClass = "\\app\\admin\\model\\{$val['modelFilename']}";
            if (class_exists($relationModelClass) && method_exists(new $relationModelClass, 'getName')) {
                $tableName = (new $relationModelClass)->getName();
                if (CommonTool::humpToLine(lcfirst($tableName)) == CommonTool::humpToLine(lcfirst($key))) {
                    continue;
                }
            }

            $extendNamespaceArray = explode($this->DS, $val['modelFilename']);
            $extendNamespace      = null;
            if (count($extendNamespaceArray) > 1) {
                array_pop($extendNamespaceArray);
                $extendNamespace = '\\' . implode('\\', $extendNamespaceArray);
            }

            $relationModelValue                 = CommonTool::replaceTemplate(
                $this->getTemplate("model{$this->DS}model"),
                [
                    'modelName'      => $val['modelName'],
                    'modelNamespace' => "app\admin\model{$extendNamespace}",
                    'prefix_table'   => $this->tablePrefix == config('database.connections.mysql.prefix') ? "" : $this->tablePrefix . $this->table,
                    'table'          => $key,
                    'deleteTime'     => $val['delete'] ? '"delete_time"' : 'false',
                    'relationList'   => '',
                    'selectList'     => '',
                    'selectArrays'   => "[]",
                ]
            );
            $this->fileList[$relationModelFile] = $relationModelValue;
        }
        return $this;
    }

    protected function renderView(): static
    {
         
        $viewIndexFile                  = "{$this->rootDir}app{$this->DS}admin{$this->DS}view{$this->DS}{$this->viewFilename}{$this->DS}index.html";
        $viewIndexValue                 = CommonTool::replaceTemplate(
            $this->getTemplate("view{$this->DS}index"),
            [
                'controllerUrl' => $this->controllerUrl,
                'notesScript'   => $this->formatNotesScript(),
            ]
        );
        $this->fileList[$viewIndexFile] = $viewIndexValue;

        $viewAddFile = "{$this->rootDir}app{$this->DS}admin{$this->DS}view{$this->DS}{$this->viewFilename}{$this->DS}add.html";
        $addFormList = '';
        foreach ($this->tableColumns as $field => $val) {

            if (in_array($field, ['id', 'create_time'])) {
                continue;
            }

            $templateFile = "view{$this->DS}module{$this->DS}input";
            $define       = '';

            if ($val['formType'] == 'image') {
                $templateFile = "view{$this->DS}module{$this->DS}image";
            } elseif ($val['formType'] == 'images') {
                $templateFile = "view{$this->DS}module{$this->DS}images";
                $define       = $val['define'] ?? '|';
                if (strlen($define) > 5) $define = '|';
            } elseif ($val['formType'] == 'file') {
                $templateFile = "view{$this->DS}module{$this->DS}file";
            } elseif ($val['formType'] == 'files') {
                $templateFile = "view{$this->DS}module{$this->DS}files";
                $define       = $val['define'] ?? '|';
            } elseif ($val['formType'] == 'editor') {
                $templateFile   = "view{$this->DS}module{$this->DS}editor";
                $val['default'] = '""';
            } elseif ($val['formType'] == 'date') {
                $templateFile = "view{$this->DS}module{$this->DS}date";
                $define       = 'date';
            } elseif ($val['formType'] == 'datetime') {
                $templateFile = "view{$this->DS}module{$this->DS}date";
                $define       = 'datetime';
            } elseif ($val['formType'] == 'radio') {
                $templateFile = "view{$this->DS}module{$this->DS}radio";
                if (!empty($val['define'])) {
                    $define = $this->buildRadioView($field, '');
                }
            } elseif ($val['formType'] == 'checkbox') {
                $templateFile = "view{$this->DS}module{$this->DS}checkbox";
                if (!empty($val['define'])) {
                    $define = $this->buildCheckboxView($field, '');
                }
            } elseif ($val['formType'] == 'select') {
                $templateFile = "view{$this->DS}module{$this->DS}select";
                if (isset($val['bindRelation'])) {
                    $define = $this->buildOptionView($field);
                } elseif (!empty($val['define'])) {
                    $define = $this->buildOptionView($field);
                }
            } elseif ($field == 'remark' || $val['formType'] == 'textarea') {
                $templateFile = "view{$this->DS}module{$this->DS}textarea";
            } elseif ($field == 'sort') {
                $templateFile = "view{$this->DS}module{$this->DS}sort";
            }
            $addFormList .= CommonTool::replaceTemplate(
                $this->getTemplate($templateFile),
                [
                    'comment'  => $val['comment'],
                    'field'    => $field,
                    'required' => $this->buildRequiredHtml($val['required']),
                    'value'    => $val['default'],
                    'define'   => $define,
                ]
            );
        }
        $viewAddValue                 = CommonTool::replaceTemplate(
            $this->getTemplate("view{$this->DS}form"),
            [
                'formList' => $addFormList,
            ]
        );
        $this->fileList[$viewAddFile] = $viewAddValue;

        $viewEditFile = "{$this->rootDir}app{$this->DS}admin{$this->DS}view{$this->DS}{$this->viewFilename}{$this->DS}edit.html";
        $editFormList = '';
        foreach ($this->tableColumns as $field => $val) {

            if (in_array($field, ['id', 'create_time'])) {
                continue;
            }

            $templateFile = "view{$this->DS}module{$this->DS}input";

            $define = '';
            $value  = '{$row.' . $field . '|default=\'\'}';

            if ($val['formType'] == 'image') {
                $templateFile = "view{$this->DS}module{$this->DS}image";
            } elseif ($val['formType'] == 'images') {
                $templateFile = "view{$this->DS}module{$this->DS}images";
            } elseif ($val['formType'] == 'file') {
                $templateFile = "view{$this->DS}module{$this->DS}file";
            } elseif ($val['formType'] == 'files') {
                $templateFile = "view{$this->DS}module{$this->DS}files";
            } elseif ($val['formType'] == 'editor') {
                $templateFile = "view{$this->DS}module{$this->DS}editor";
                $value        = '$row["' . $field . '"]';
            } elseif ($val['formType'] == 'date') {
                $templateFile = "view{$this->DS}module{$this->DS}date";
                $define       = 'date';
            } elseif ($val['formType'] == 'datetime') {
                $templateFile = "view{$this->DS}module{$this->DS}date";
                $define       = 'datetime';
            } elseif ($val['formType'] == 'radio') {
                $templateFile = "view{$this->DS}module{$this->DS}radio";
                if (!empty($val['define'])) {
                    $define = $this->buildRadioView($field, '{if $row.' . $field . '==$k}checked{/if}');
                }
            } elseif ($val['formType'] == 'checkbox') {
                $templateFile = "view{$this->DS}module{$this->DS}checkbox";
                if (!empty($val['define'])) {
                    $define = $this->buildCheckboxView($field, '{if $row.' . $field . '==$k}checked{/if}');
                }
            } elseif ($val['formType'] == 'select') {
                $templateFile = "view{$this->DS}module{$this->DS}select";
                if (isset($val['bindRelation'])) {
                    $define = $this->buildOptionView($field, '{if $row.' . $field . '==$k}selected{/if}');
                } elseif (!empty($val['define'])) {
                    $define = $this->buildOptionView($field, '{if $row.' . $field . '==$k}selected{/if}');
                }
            } elseif ($field == 'remark' || $val['formType'] == 'textarea') {
                $templateFile = "view{$this->DS}module{$this->DS}textarea";
                $value        = '{$row.' . $field . '|raw|default=\'\'}';
            } elseif ($field == 'sort') {
                $templateFile = "view{$this->DS}module{$this->DS}sort";
            }
            $editFormList .= CommonTool::replaceTemplate(
                $this->getTemplate($templateFile),
                [
                    'comment'  => $val['comment'],
                    'field'    => $field,
                    'required' => $this->buildRequiredHtml($val['required']),
                    'value'    => $value,
                    'define'   => $define,
                ]
            );
        }
        $viewEditValue                 = CommonTool::replaceTemplate(
            $this->getTemplate("view{$this->DS}form"),
            [
                'formList' => $editFormList,
            ]
        );
        $this->fileList[$viewEditFile] = $viewEditValue;

        $viewRecycleFile                  = "{$this->rootDir}app{$this->DS}admin{$this->DS}view{$this->DS}{$this->viewFilename}{$this->DS}recycle.html";
        $viewRecycleValue                 = CommonTool::replaceTemplate(
            $this->getTemplate("view{$this->DS}recycle"),
            [
                'controllerUrl' => $this->controllerUrl,
                'notesScript'   => $this->formatNotesScript(),
            ]
        );
        $this->fileList[$viewRecycleFile] = $viewRecycleValue;
        return $this;
    }

    protected function renderJs(): static
    {
        $jsFile = "{$this->rootDir}public{$this->DS}static{$this->DS}admin{$this->DS}js{$this->DS}{$this->jsFilename}.js";

        $indexCols = "    {type: 'checkbox'},\r";

        foreach ($this->tableColumns as $field => $val) {

            if ($val['formType'] == 'image') {
                $templateValue = "{field: '{$field}', title: '{$val['comment']}', templet: ea.table.image}";
            } elseif ($val['formType'] == 'datetime') {
                $templateValue = "{field: '{$field}', search: 'range', title: '{$val['comment']}'}";
            } elseif ($val['formType'] == 'images') {
                continue;
            } elseif ($val['formType'] == 'file') {
                $templateValue = "{field: '{$field}', title: '{$val['comment']}', templet: ea.table.url}";
            } elseif ($val['formType'] == 'files') {
                continue;
            } elseif ($val['formType'] == 'editor') {
                continue;
            } elseif (in_array($field, $this->switchFields)) {
                if (!empty($val['define'])) {
                    $templateValue = "{field: '{$field}', search: 'select', selectList: notes?.{$field} || {}, title: '{$val['comment']}', templet: ea.table.switch}";
                } else {
                    $templateValue = "{field: '{$field}', title: '{$val['comment']}', templet: ea.table.switch}";
                }
            } elseif (in_array($val['formType'], ['select', 'checkbox', 'radio', 'switch'])) {
                if (!empty($val['define'])) {
                    $templateValue = "{field: '{$field}', search: 'select', selectList: notes?.{$field} || {}, title: '{$val['comment']}'}";
                } else {
                    $templateValue = "{field: '{$field}', title: '{$val['comment']}'}";
                }
            } elseif ($field == 'remark') {
                $templateValue = "{field: '{$field}', title: '{$val['comment']}', templet: ea.table.text}";
            } elseif (in_array($field, $this->sortFields)) {
                $templateValue = "{field: '{$field}', title: '{$val['comment']}', edit: 'text'}";
            } else {
                $templateValue = "{field: '{$field}', title: '{$val['comment']}'}";
            }
            $indexCols .= $this->formatColsRow("{$templateValue},\r");
        }

        foreach ($this->relationArray as $table => $tableVal) {
            $table = CommonTool::humpToLine($table);
            foreach ($tableVal['tableColumns'] as $field => $val) {
                if ($val['formType'] == 'image') {
                    $templateValue = "{field: '{$table}.{$field}', title: '{$val['comment']}', templet: ea.table.image}";
                } elseif ($val['formType'] == 'images') {
                    continue;
                } elseif ($val['formType'] == 'file') {
                    $templateValue = "{field: '{$table}.{$field}', title: '{$val['comment']}', templet: ea.table.url}";
                } elseif ($val['formType'] == 'files') {
                    continue;
                } elseif ($val['formType'] == 'editor') {
                    continue;
                } elseif ($val['formType'] == 'select') {
                    $templateValue = "{field: '{$table}.{$field}', title: '{$val['comment']}'}";
                } elseif ($field == 'remark') {
                    $templateValue = "{field: '{$table}.{$field}', title: '{$val['comment']}', templet: ea.table.text}";
                } elseif (in_array($field, $this->switchFields)) {
                    $templateValue = "{field: '{$table}.{$field}', title: '{$val['comment']}', templet: ea.table.switch}";
                } elseif (in_array($field, $this->sortFields)) {
                    $templateValue = "{field: '{$table}.{$field}', title: '{$val['comment']}', edit: 'text'}";
                } else {
                    $templateValue = "{field: '{$table}.{$field}', title: '{$val['comment']}'}";
                }

                if ($templateValue) $indexCols .= $this->formatColsRow("{$templateValue},\r");
            }
        }

        $recycleCols = $indexCols;
        $indexCols   .= $this->formatColsRow("{width: 250, title: '操作', templet: ea.table.tool},\r");

        $jsValue                 = CommonTool::replaceTemplate(
            $this->getTemplate("static{$this->DS}js"),
            [
                'controllerUrl' => $this->controllerUrl,
                'indexCols'     => $indexCols,
                'recycleCols'   => $recycleCols,
            ]
        );
        $this->fileList[$jsFile] = $jsValue;
        return $this;
    }

    protected function check(): static
    {
         
        if ($this->force) {
            return $this;
        }
        foreach ($this->fileList as $key => $val) {
            if (is_file($key)) {
                throw new FileException("文件已存在：{$key}");
            }
        }
        return $this;
    }

    public function create(): array
    {
        $this->check();
        foreach ($this->fileList as $key => $val) {

            $fileArray = explode($this->DS, $key);
            array_pop($fileArray);
            $fileDir = implode($this->DS, $fileArray);
            if (!is_dir($fileDir)) {
                mkdir($fileDir, 0775, true);
            }

            file_put_contents($key, $val);
        }
        return array_keys($this->fileList);
    }

    public function delete(): array
    {
        $deleteFile = [];
        foreach ($this->fileList as $key => $val) {
            if (is_file($key)) {
                unlink($key);
                $deleteFile[] = $key;
            }
        }
        return $deleteFile;
    }

    protected function checkContain($string, $array): bool
    {
        foreach ($array as $vo) {
            if (str_starts_with($vo, $string)) {
                return true;
            }
            if (str_ends_with($vo, $string)) {
                return true;
            }
        }
        return false;
    }

    protected function formatColsRow($value): string
    {
        return "                    {$value}";
    }

    protected function getTemplate($name): bool|string
    {
        return file_get_contents("{$this->dir}{$this->DS}templates{$this->DS}{$name}.code");
    }

    protected function checkCommentFormType(string $formType = ''): ?string
    {
        $classProperties = get_class_vars(get_class($this));
        foreach ($classProperties as $property => $classProperty) {
            if (empty($property)) continue;
            if (str_ends_with($property, 'FieldSuffix')) {
                if (in_array($formType, $this->$property)) {
                    return $this->$property[0] ?? '';
                }
            }
        }
        return '';
    }

    protected function formatNotesScript(): string
    {
        return '    let notes = JSON.parse(\'{$notes|json_encode=256|raw}\');';
    }
}

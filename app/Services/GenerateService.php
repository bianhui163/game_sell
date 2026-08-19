<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use App\Models\AdminMenu;

/**
 * 代码生成器服务
 * 参考 person 项目 GenerateService，适配 game_sell 架构（Laravel 8 + Vue3 + Element Plus + RBAC）
 */
class GenerateService
{
    /**
     * 获取数据库表列表
     */
    public function getTableList(): array
    {
        $dbName = config('database.connections.mysql.database');
        $sql = "SELECT TABLE_NAME as name, TABLE_COMMENT as comment 
                FROM information_schema.TABLES 
                WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE'";
        $list = DB::select($sql, [$dbName]);
        $list = json_decode(json_encode($list), true);
        return $list ?: [];
    }

    /**
     * 获取表字段信息
     */
    public function getColumnList(string $tableName): array
    {
        $dbName = config('database.connections.mysql.database');
        $rows = DB::select(
            "SELECT COLUMN_NAME, COLUMN_DEFAULT, DATA_TYPE, COLUMN_TYPE, COLUMN_COMMENT, IS_NULLABLE, EXTRA
             FROM information_schema.COLUMNS 
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?
             ORDER BY ORDINAL_POSITION",
            [$dbName, $tableName]
        );
        $rows = json_decode(json_encode($rows), true);

        $fields = [];
        foreach ($rows as $row) {
            $column = [
                'name' => $row['COLUMN_NAME'],
                'default' => $row['COLUMN_DEFAULT'],
                'data_type' => $row['DATA_TYPE'],
                'type' => $row['COLUMN_TYPE'],
                'comment' => $row['COLUMN_COMMENT'],
                'nullable' => $row['IS_NULLABLE'] === 'YES',
                'extra' => $row['EXTRA'],
                'is_image' => $this->isImageField($row['COLUMN_NAME']),
                'is_textarea' => $this->isTextareaField($row['COLUMN_NAME']),
                'is_enum' => false,
                'enum_values' => [],
            ];

            // 解析注释中的枚举值（格式：状态：1启用 2禁用）
            if (strpos($row['COLUMN_COMMENT'], '：') !== false) {
                $parts = explode('：', $row['COLUMN_COMMENT'], 2);
                $column['comment'] = $parts[0];
                $column['is_enum'] = true;
                $column['enum_values'] = $this->parseEnumValues($parts[1]);
            }

            $fields[] = $column;
        }
        return $fields;
    }

    /**
     * 判断是否图片字段
     */
    protected function isImageField(string $name): bool
    {
        $keywords = ['cover', 'avatar', 'image', 'logo', 'pic', 'img', 'icon'];
        $lower = strtolower($name);
        foreach ($keywords as $kw) {
            if (strpos($lower, $kw) !== false) return true;
        }
        return false;
    }

    /**
     * 判断是否多行文本字段
     */
    protected function isTextareaField(string $name): bool
    {
        $keywords = ['note', 'content', 'description', 'intro', 'remark', 'detail'];
        $lower = strtolower($name);
        foreach ($keywords as $kw) {
            if (strpos($lower, $kw) !== false) return true;
        }
        return false;
    }

    /**
     * 解析枚举值（格式：1启用 2禁用）
     */
    protected function parseEnumValues(string $str): array
    {
        $values = [];
        // 匹配 数字+文字 模式
        if (preg_match_all('/(\d+)([^\d]+)/u', $str, $matches)) {
            $tagTypes = ['', 'success', 'warning', 'danger', 'info'];
            $count = count($matches[1]);
            for ($i = 0; $i < $count; $i++) {
                $values[] = [
                    'value' => (int) $matches[1][$i],
                    'label' => trim($matches[2][$i]),
                    'tag_type' => $tagTypes[min($i, 4)],
                ];
            }
        }
        return $values;
    }

    /**
     * 一键生成全套代码
     */
    public function generate(array $params): array
    {
        $tableName = $params['table'] ?? '';
        $menuTitle = $params['title'] ?? '';
        $menuIcon = $params['icon'] ?? 'Menu';
        $parentId = (int) ($params['parent_id'] ?? 0);

        if (!$tableName || !$menuTitle) {
            return ['success' => false, 'message' => '表名和菜单名称不能为空'];
        }

        // 去除表前缀生成模块名
        $prefix = config('database.connections.mysql.prefix');
        $pureName = $tableName;
        if ($prefix && strpos($tableName, $prefix) === 0) {
            $pureName = substr($tableName, strlen($prefix));
        }

        // 模块名（帕斯卡）：t_game_category -> GameCategory
        $moduleName = $this->toPascalCase($pureName);
        // 路由路径名（短横线）：game_category -> game-category
        $routeName = str_replace('_', '-', $pureName);
        // Vue 组件名
        $componentName = $moduleName;

        $columnList = $this->getColumnList($tableName);

        $generated = [];
        $generated[] = $this->generateModel($moduleName, $menuTitle, $tableName, $columnList);
        $generated[] = $this->generateService($moduleName, $menuTitle, $columnList);
        $generated[] = $this->generateController($moduleName, $menuTitle, $columnList);
        $generated[] = $this->generateVue($componentName, $menuTitle, $routeName, $columnList);
        $generated[] = $this->generateRoute($moduleName, $routeName, $menuTitle);
        $this->generateMenu($routeName, $menuTitle, $menuIcon, $parentId, $columnList);

        return [
            'success' => true,
            'message' => '代码生成成功',
            'files' => $generated,
        ];
    }

    /**
     * 生成 Model
     */
    protected function generateModel(string $moduleName, string $title, string $table, array $columns): string
    {
        $fillable = array_filter(array_map(fn($c) => $c['name'], $columns), fn($n) => !in_array($n, ['id', 'create_time', 'update_time']));
        $fillableStr = implode("', '", $fillable);

        $content = "<?php\n\nnamespace App\Models;\n\nclass {$moduleName} extends BaseModel\n{\n    protected \$table = '{$table}';\n\n    protected \$fillable = [\n        '{$fillableStr}',\n    ];\n";

        // casts
        $casts = [];
        foreach ($columns as $col) {
            if ($col['is_image'] || $col['is_enum'] || in_array($col['name'], ['images', 'status', 'sort', 'type'])) {
                if ($col['is_image'] || $col['name'] === 'images') {
                    $casts[$col['name']] = 'array';
                } elseif ($col['data_type'] === 'tinyint' || $col['data_type'] === 'int' || $col['data_type'] === 'smallint') {
                    $casts[$col['name']] = 'integer';
                }
            }
        }
        if (!empty($casts)) {
            $content .= "\n    protected \$casts = [\n";
            foreach ($casts as $field => $type) {
                $content .= "        '{$field}' => '{$type}',\n";
            }
            $content .= "    ];\n";
        }

        $content .= "}\n";

        $path = app_path("Models/{$moduleName}.php");
        File::put($path, $content);
        return $path;
    }

    /**
     * 生成 Service
     */
    protected function generateService(string $moduleName, string $title, array $columns): string
    {
        $modelName = "App\\Models\\{$moduleName}";
        $content = "<?php\n\nnamespace App\Services;\n\nuse {$modelName};\nuse Illuminate\Support\Facades\DB;\n\nclass {$moduleName}Service\n{\n    protected \$model;\n\n    public function __construct()\n    {\n        \$this->model = new {$moduleName}();\n    }\n\n    public function getList(array \$filters = [], int \$perPage = 20)\n    {\n        \$query = {$modelName}::query();\n";

        // 生成筛选条件
        foreach ($columns as $col) {
            if (in_array($col['name'], ['name', 'title'])) {
                $content .= "        if (!empty(\$filters['{$col['name']}'])) {\n            \$query->where('{$col['name']}', 'like', \"%{\$filters['{$col['name']}']}%\");\n        }\n";
            } elseif ($col['is_enum'] || ($col['data_type'] === 'tinyint' && in_array($col['name'], ['status', 'type']))) {
                $content .= "        if (isset(\$filters['{$col['name']}']) && \$filters['{$col['name']}'] !== '') {\n            \$query->where('{$col['name']}', \$filters['{$col['name']}']);\n        }\n";
            }
        }

        $content .= "        return \$query->orderByDesc('id')->paginate(\$perPage);\n    }\n\n    public function create(array \$data)\n    {\n        return \$this->model->create(\$data);\n    }\n\n    public function update(int \$id, array \$data)\n    {\n        \$item = \$this->model->findOrFail(\$id);\n        \$item->update(\$data);\n        return \$item;\n    }\n\n    public function delete(int \$id)\n    {\n        return \$this->model->findOrFail(\$id)->delete();\n    }\n}\n";

        $path = app_path("Services/{$moduleName}Service.php");
        File::put($path, $content);
        return $path;
    }

    /**
     * 生成 Controller
     */
    protected function generateController(string $moduleName, string $title, array $columns): string
    {
        $content = "<?php\n\nnamespace App\\Http\\Controllers\\Api;\n\nuse App\\Http\\Controllers\\Controller;\nuse App\\Traits\\ApiResponse;\nuse App\\Services\\{$moduleName}Service;\nuse Illuminate\\Http\\Request;\n\nclass {$moduleName}Controller extends Controller\n{\n    use ApiResponse;\n\n    protected \$service;\n\n    public function __construct({$moduleName}Service \$service)\n    {\n        \$this->service = \$service;\n    }\n\n    public function list(Request \$request)\n    {\n        \$filters = \$request->only(['keyword', 'status']);\n        \$perPage = \$request->input('page_size', 20);\n        \$list = \$this->service->getList(\$filters, \$perPage);\n        return \$this->successPaginate(\$list);\n    }\n\n    public function show(int \$id)\n    {\n        \$item = \$this->service->getList([], 1);\n        return \$this->success(\$item);\n    }\n\n    public function store(Request \$request)\n    {\n        try {\n            \$item = \$this->service->create(\$request->all());\n            return \$this->success(\$item, '创建成功', 201);\n        } catch (\\Exception \$e) {\n            return \$this->error(\$e->getMessage(), 422);\n        }\n    }\n\n    public function update(Request \$request, int \$id)\n    {\n        try {\n            \$item = \$this->service->update(\$id, \$request->all());\n            return \$this->success(\$item, '更新成功');\n        } catch (\\Exception \$e) {\n            return \$this->error(\$e->getMessage(), 422);\n        }\n    }\n\n    public function destroy(int \$id)\n    {\n        try {\n            \$this->service->delete(\$id);\n            return \$this->success(null, '删除成功');\n        } catch (\\Exception \$e) {\n            return \$this->error(\$e->getMessage(), 422);\n        }\n    }\n}\n";

        $path = app_path("Http/Controllers/Api/{$moduleName}Controller.php");
        File::put($path, $content);
        return $path;
    }

    /**
     * 生成 Vue 页面
     */
    protected function generateVue(string $componentName, string $title, string $routeName, array $columns): string
    {
        // 构建表格列
        $tableColumns = "";
        $formItems = "";
        $searchItems = "";

        foreach ($columns as $col) {
            if (in_array($col['name'], ['id', 'create_time', 'update_time'])) continue;

            $label = $col['comment'] ?: $col['name'];

            // 表格列
            if ($col['is_enum']) {
                $options = "";
                foreach ($col['enum_values'] as $val) {
                    $options .= "      <el-option label=\"{$val['label']}\" :value=\"{$val['value']}\" />\n";
                }
                $tableColumns .= "      <el-table-column label=\"{$label}\" width=\"120\" align=\"center\">\n        <template #default=\"{ row }\">\n          <el-tag size=\"small\">{{ get{$this->toPascalCase($col['name'])}Text(row.{$col['name']}) }}</el-tag>\n        </template>\n      </el-table-column>\n";
                $formItems .= "        <el-form-item label=\"{$label}\" prop=\"{$col['name']}\">\n          <el-select v-model=\"form.{$col['name']}\" placeholder=\"请选择{$label}\" style=\"width: 100%\">\n{$options}      </el-select>\n        </el-form-item>\n";
                $searchItems .= "        <el-form-item label=\"{$label}\">\n          <el-select v-model=\"filters.{$col['name']}\" placeholder=\"全部\" clearable style=\"width: 140px\">\n{$options}      </el-select>\n        </el-form-item>\n";
            } elseif ($col['is_image']) {
                $tableColumns .= "      <el-table-column label=\"{$label}\" width=\"100\" align=\"center\">\n        <template #default=\"{ row }\">\n          <el-image v-if=\"row.{$col['name']}\" :src=\"row.{$col['name']}\" style=\"width: 40px; height: 40px; border-radius: 4px\" fit=\"cover\" />\n          <span v-else>-</span>\n        </template>\n      </el-table-column>\n";
                $formItems .= "        <el-form-item label=\"{$label}\" prop=\"{$col['name']}\">\n          <el-input v-model=\"form.{$col['name']}\" placeholder=\"请输入{$label}URL\" />\n        </el-form-item>\n";
            } elseif ($col['is_textarea']) {
                $tableColumns .= "      <el-table-column prop=\"{$col['name']}\" label=\"{$label}\" min-width=\"200\" show-overflow-tooltip />\n";
                $formItems .= "        <el-form-item label=\"{$label}\" prop=\"{$col['name']}\">\n          <el-input v-model=\"form.{$col['name']}\" type=\"textarea\" :rows=\"3\" placeholder=\"请输入{$label}\" />\n        </el-form-item>\n";
            } else {
                $tableColumns .= "      <el-table-column prop=\"{$col['name']}\" label=\"{$label}\" min-width=\"120\" show-overflow-tooltip />\n";
                $formItems .= "        <el-form-item label=\"{$label}\" prop=\"{$col['name']}\">\n          <el-input v-model=\"form.{$col['name']}\" placeholder=\"请输入{$label}\" />\n        </el-form-item>\n";
            }
        }

        // 枚举映射函数
        $enumMaps = "";
        foreach ($columns as $col) {
            if ($col['is_enum'] && !empty($col['enum_values'])) {
                $pascalName = $this->toPascalCase($col['name']);
                $mapItems = "";
                foreach ($col['enum_values'] as $val) {
                    $mapItems .= "      {$val['value']}: '{$val['label']}',\n";
                }
                $enumMaps .= "const {$col['name']}Map = {\n{$mapItems}    }\n    function get{$pascalName}Text(val) {\n      return {$col['name']}Map[val] || '-'\n    }\n";
            }
        }

        $content = "<template>\n  <div class=\"{$routeName}-page\">\n    <h2 class=\"page-title\">{$title}</h2>\n\n    <el-card shadow=\"never\" class=\"filter-card\">\n      <el-form :inline=\"true\" :model=\"filters\" class=\"filter-form\">\n{$searchItems}        <el-form-item>\n          <el-button type=\"primary\" @click=\"fetchList\">查询</el-button>\n          <el-button @click=\"reset\">重置</el-button>\n          <el-button type=\"success\" @click=\"openCreate\">新增</el-button>\n        </el-form-item>\n      </el-form>\n    </el-card>\n\n    <el-card shadow=\"never\" class=\"table-card\">\n      <el-table v-loading=\"loading\" :data=\"list\" border stripe>\n        <el-table-column prop=\"id\" label=\"ID\" width=\"80\" />\n{$tableColumns}        <el-table-column label=\"创建时间\" width=\"170\">\n          <template #default=\"{ row }\">{{ row.create_time }}</template>\n        </el-table-column>\n        <el-table-column label=\"操作\" width=\"150\" fixed=\"right\">\n          <template #default=\"{ row }\">\n            <el-button type=\"primary\" link size=\"small\" @click=\"openEdit(row)\">编辑</el-button>\n            <el-popconfirm title=\"确定删除？\" @confirm=\"handleDelete(row)\">\n              <template #reference>\n                <el-button type=\"danger\" link size=\"small\">删除</el-button>\n              </template>\n            </el-popconfirm>\n          </template>\n        </el-table-column>\n      </el-table>\n      <div class=\"pagination-wrapper\">\n        <el-pagination v-model:current-page=\"pagination.page\" v-model:page-size=\"pagination.size\" :total=\"pagination.total\" :page-sizes=\"[10,20,50]\" layout=\"total, sizes, prev, pager, next\" background @size-change=\"fetchList\" @current-change=\"fetchList\" />\n      </div>\n    </el-card>\n\n    <el-dialog v-model=\"dialogVisible\" :title=\"isEdit ? '编辑{$title}' : '新增{$title}'\" width=\"600px\" :close-on-click-modal=\"false\" destroy-on-close>\n      <el-form ref=\"formRef\" :model=\"form\" label-width=\"100px\">\n{$formItems}      </el-form>\n      <template #footer>\n        <el-button @click=\"dialogVisible = false\">取消</el-button>\n        <el-button type=\"primary\" :loading=\"submitLoading\" @click=\"submitForm\">确定</el-button>\n      </template>\n    </el-dialog>\n  </div>\n</template>\n\n<script setup>\nimport { ref, reactive, onMounted } from 'vue'\nimport { ElMessage } from 'element-plus'\nimport api from '@/utils/api'\n\n{$enumMaps}const loading = ref(false)\nconst list = ref([])\nconst pagination = reactive({ page: 1, size: 20, total: 0 })\nconst filters = reactive({})\nconst dialogVisible = ref(false)\nconst submitLoading = ref(false)\nconst isEdit = ref(false)\nconst editingId = ref(null)\nconst formRef = ref(null)\nconst form = reactive({})\n\nasync function fetchList() {\n  loading.value = true\n  try {\n    const res = await api.get('/admin/{$routeName}', { params: { ...filters, page: pagination.page, page_size: pagination.size } })\n    list.value = res.data.data.data || []\n    pagination.total = res.data.data.total || 0\n  } catch (e) {\n    ElMessage.error('加载失败')\n  } finally {\n    loading.value = false\n  }\n}\n\nfunction reset() {\n  Object.keys(filters).forEach(k => filters[k] = '')\n  fetchList()\n}\n\nfunction openCreate() {\n  isEdit.value = false\n  Object.keys(form).forEach(k => form[k] = '')\n  dialogVisible.value = true\n}\n\nfunction openEdit(row) {\n  isEdit.value = true\n  editingId.value = row.id\n  Object.assign(form, row)\n  dialogVisible.value = true\n}\n\nasync function submitForm() {\n  submitLoading.value = true\n  try {\n    if (isEdit.value) {\n      await api.put('/admin/{$routeName}/' + editingId.value, form)\n      ElMessage.success('更新成功')\n    } else {\n      await api.post('/admin/{$routeName}', form)\n      ElMessage.success('创建成功')\n    }\n    dialogVisible.value = false\n    fetchList()\n  } catch (e) {\n    ElMessage.error(e.response?.data?.message || '操作失败')\n  } finally {\n    submitLoading.value = false\n  }\n}\n\nasync function handleDelete(row) {\n  try {\n    await api.delete('/admin/{$routeName}/' + row.id)\n    ElMessage.success('删除成功')\n    fetchList()\n  } catch (e) {\n    ElMessage.error('删除失败')\n  }\n}\n\nonMounted(() => {\n  fetchList()\n})\n</script>\n\n<style scoped>\n.page-title { font-size: 20px; font-weight: 600; margin: 0 0 16px; }\n.filter-card { margin-bottom: 16px; }\n.pagination-wrapper { margin-top: 16px; display: flex; justify-content: flex-end; }\n</style>\n";

        $path = base_path("frontend/src/views/admin/{$componentName}.vue");
        $dir = dirname($path);
        if (!File::isDirectory($dir)) {
            File::makeDirectory($dir, 0777, true);
        }
        File::put($path, $content);
        return $path;
    }

    /**
     * 生成 API 路由（追加到 routes/api_generated.php）
     */
    protected function generateRoute(string $moduleName, string $routeName, string $title): string
    {
        $controllerClass = "App\\Http\\Controllers\\Api\\{$moduleName}Controller";
        $content = '<?php' . "\n\nuse {$controllerClass};\n\n// {$title} - 自动生成路由\nRoute::prefix('admin')->middleware(['auth:sanctum', 'admin'])->group(function () {\n    Route::get('/{$routeName}', [{$moduleName}Controller::class, 'list']);\n    Route::get('/{$routeName}/{id}', [{$moduleName}Controller::class, 'show']);\n    Route::post('/{$routeName}', [{$moduleName}Controller::class, 'store']);\n    Route::put('/{$routeName}/{id}', [{$moduleName}Controller::class, 'update']);\n    Route::delete('/{$routeName}/{id}', [{$moduleName}Controller::class, 'destroy']);\n});\n";

        $path = base_path("routes/api_generated/{$moduleName}.php");
        $dir = dirname($path);
        if (!File::isDirectory($dir)) {
            File::makeDirectory($dir, 0777, true);
        }
        File::put($path, $content);
        return $path;
    }

    /**
     * 写入菜单记录到 sys_admin_menu
     */
    protected function generateMenu(string $routeName, string $title, string $icon, int $parentId, array $columns): void
    {
        // 检查是否已存在
        $existing = AdminMenu::where('path', $routeName)->first();
        if ($existing) {
            return;
        }

        $maxSort = AdminMenu::where('parent_id', $parentId)->max('sort') ?: 0;
        AdminMenu::create([
            'parent_id' => $parentId,
            'title' => $title,
            'path' => $routeName,
            'component' => $this->toPascalCase(str_replace('-', '_', $routeName)),
            'icon' => $icon,
            'permission' => '',
            'sort' => $maxSort + 1,
            'is_menu' => 1,
            'visible' => 1,
            'status' => 1,
        ]);
    }

    /**
     * 下划线转帕斯卡命名
     */
    protected function toPascalCase(string $name): string
    {
        return str_replace(' ', '', ucwords(str_replace(['_', '-'], ' ', $name)));
    }
}

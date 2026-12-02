<?php declare(strict_types = 1);

return [
    'title' => '文档',
    'buttons' => [
        'select' => '选择文档',
        'save' => '保存文档',
        'reload' => '重新加载列表',
        'download' => '下载',
        'delete' => '删除',
        'remove' => '移除',
    ],
    'labels' => [
        'drop' => '将文档拖到此处上传。',
        'empty' => '暂无文档。',
        'name' => '名称',
        'size' => '大小',
        'actions' => '操作',
    ],
    'errors' => [
        'cleanup' => '删除已记录，但部分文件未能从服务器移除。请联系管理员。',
        'type' => '仅允许有效的 PDF、DOCX 和 ODT 文档。',
        'size' => '每个文档最大为 {0} KB。',
        'count' => '每次最多上传 {0} 个文档。',
        'upload' => '文档上传失败。',
        'required' => '请至少选择一个文档。',
        'validation' => '请检查所选文档。',
        'request' => '请求无效。',
        'operation' => '文档操作失败。',
    ],
    'messages' => [
        'saved' => '文档已保存。',
        'deleted' => '文档已删除。',
        'confirmDelete' => '是否删除此文档？',
    ],
];

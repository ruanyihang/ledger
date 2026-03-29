<?php

namespace app\miniapp\controller;
use app\BaseController;
use think\facade\Session;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\SignatureInvalidException;
use think\facade\Request;

class Common extends BaseController
{

    public function check_login(){
        $authHeader = Request::header('Authorization');
        $data = $this->parseJwtToken($authHeader);
        if($data && isset($data['user_id'])){
            return $data;
        }else{
            throw_exception('未登录，请登录',1001);
        }
    }
    /**
     * 导出 Excel 文件（二维数组版本）
     *
     * @param array $title 标题数组，如：['ID', '姓名', '年龄', '部门']
     * @param array $data 二维数据数组，如：
     * [
     *     [
     *         ['data' => 1, 'colspan' => 1, 'rowspan' => 1],
     *         ['data' => '张三', 'colspan' => 1, 'rowspan' => 1],
     *         ['data' => 25, 'colspan' => 1, 'rowspan' => 1],
     *         ['data' => '技术部', 'colspan' => 1, 'rowspan' => 1]
     *     ],
     *     [
     *         ['data' => 2, 'colspan' => 2, 'rowspan' => 1],
     *         ['data' => '李四'],
     *         ['data' => 30],
     *         ['data' => '市场部']
     *     ]
     * ]
     * @param string $filename 文件名（不带扩展名）
     * @param string $sheetName 工作表名称
     * @return void
     */
    function exportExcel(array $title, array $data, string $filename = 'export', string $sheetName = 'Sheet1')
    {
        try {
            // 创建 Spreadsheet 对象
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle($sheetName);

            // 获取列数（根据标题）
            $columnCount = count($title);

            // 设置标题行样式
            $titleStyle = [
                'font' => [
                    'bold' => true,
                    'size' => 12,
                    'color' => ['rgb' => 'FFFFFF']
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '4472C4']
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => '000000']
                    ]
                ]
            ];

            // 设置数据行样式
            $dataStyle = [
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_LEFT,
                    'vertical' => Alignment::VERTICAL_CENTER
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => '000000']
                    ]
                ]
            ];

            // 写入标题行
            foreach ($title as $colIndex => $titleText) {
                $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1);
                $cellAddress = $columnLetter . '1';

                $sheet->setCellValue($cellAddress, $titleText);
                $sheet->getStyle($cellAddress)->applyFromArray($titleStyle);

                // 设置列宽（自动调整或固定宽度）
                $sheet->getColumnDimension($columnLetter)->setWidth(15);
            }

            // 写入数据行
            $rowIndex = 2; // 从第2行开始（第1行是标题）

            foreach ($data as $rowData) {
                $colIndex = 1; // 从第1列开始

                foreach ($rowData as $cellData) {
                    // 获取单元格值，默认为空字符串
                    $cellValue = $cellData['data'] ?? '';

                    // 获取合并信息，默认为1
                    $colspan = $cellData['colspan'] ?? 1;
                    $rowspan = $cellData['rowspan'] ?? 1;

                    // 转换为列字母
                    $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
                    $cellAddress = $columnLetter . $rowIndex;

                    // 设置单元格值
                    $sheet->setCellValue($cellAddress, $cellValue);

                    // 应用样式
                    $sheet->getStyle($cellAddress)->applyFromArray($dataStyle);

                    // 如果需要合并单元格
                    if ($colspan > 1 || $rowspan > 1) {
                        // 计算合并的结束位置
                        $endColumn = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + $colspan - 1);
                        $endRow = $rowIndex + $rowspan - 1;
                        $mergeRange = $cellAddress . ':' . $endColumn . $endRow;

                        // 合并单元格
                        $sheet->mergeCells($mergeRange);

                        // 设置合并后单元格的样式（水平和垂直居中）
                        $sheet->getStyle($mergeRange)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                        $sheet->getStyle($mergeRange)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                    }

                    // 移动到下一列（考虑colspan）
                    $colIndex += $colspan;
                }

                // 设置行高
                $sheet->getRowDimension($rowIndex)->setRowHeight(25);

                $rowIndex++;
            }

            // 自动调整列宽（可选）
            foreach (range('A', \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columnCount)) as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            // 设置工作表保护（可选）
            // $sheet->getProtection()->setSheet(true);

            // 输出文件
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="' . $filename . '.xlsx"');
            header('Cache-Control: max-age=0');

            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');

            exit;

        } catch (\Exception $e) {
            throw new \Exception('Excel导出失败: ' . $e->getMessage());
        }
    }

    /**
     * 导出 CSV 文件（简单版本，不需要 PhpSpreadsheet）
     *
     * @param array $title 标题数组
     * @param array $data 二维数据数组
     * @param string $filename 文件名
     */
    function exportCsv(array $title, array $data, string $filename = 'export')
    {
        try {
            // 设置头部信息
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment;filename="' . $filename . '.csv"');
            header('Cache-Control: max-age=0');

            // 打开输出流
            $output = fopen('php://output', 'w');

            // 添加 BOM 头，解决 Excel 中文乱码
            fwrite($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

            // 写入标题行
            fputcsv($output, $title);

            // 写入数据行
            foreach ($data as $row) {
                // 从二维数组提取 data 值
                $rowData = [];
                foreach ($row as $cell) {
                    $rowData[] = $cell['data'] ?? '';
                }
                fputcsv($output, $rowData);
            }

            fclose($output);
            exit;

        } catch (\Exception $e) {
            throw new \Exception('CSV导出失败: ' . $e->getMessage());
        }
    }

    function parseJwtToken($token)
    {
        $secret = env('JWT_SECRET'); // 必须与生成时使用的 secret 一致
        try {
            // 解码，指定算法
            $decoded = JWT::decode($token, new Key($secret, 'HS256'));
            // 转换为数组
            return (array) $decoded;
        } catch (ExpiredException $e) {
            // token 过期
            return false;
        } catch (SignatureInvalidException $e) {
            // 签名无效
            return false;
        } catch (\Exception $e) {
            // 其他错误
            return false;
        }
    }
}
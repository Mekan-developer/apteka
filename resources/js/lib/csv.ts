export type CsvCell = string | number | null;

/**
 * Download rows as a CSV file Excel opens directly: semicolons, a BOM for Cyrillic, and text starting
 * with = + @ - (but not a number) escaped so Excel does not run it as a formula.
 */
export function downloadCsv(filename: string, rows: CsvCell[][]): void {
    const text = rows
        .map((row) =>
            row
                .map(
                    (cell) =>
                        '"' +
                        String(cell ?? '')
                            .replace(/^[=+@-](?=\D)/, "'$&")
                            .replaceAll('"', '""') +
                        '"',
                )
                .join(';'),
        )
        .join('\r\n');

    const link = document.createElement('a');
    link.href = URL.createObjectURL(
        new Blob(['﻿' + text], { type: 'text/csv;charset=utf-8' }),
    );
    link.download = filename;
    link.click();
    setTimeout(() => URL.revokeObjectURL(link.href), 2000);
}

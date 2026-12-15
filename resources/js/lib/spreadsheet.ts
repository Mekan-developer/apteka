import { columnName } from '@/lib/excel';

export type SpreadsheetRow = {
    /** The row number as Excel shows it. */
    row: number;
    /** By zero-based column; empty columns are holes. */
    cells: string[];
};

export type Spreadsheet = {
    name: string;
    rows: SpreadsheetRow[];
};

/** Why a file could not be read; the page translates the code. */
export class SpreadsheetError extends Error {
    constructor(
        public readonly code:
            | 'too_large'
            | 'unsupported'
            | 'not_xlsx'
            | 'damaged'
            | 'zip64'
            | 'browser'
            | 'no_sheets',
    ) {
        super(code);
    }
}

const MAX_FILE_BYTES = 50 * 1024 * 1024;
const MAX_ENTRY_BYTES = 100 * 1024 * 1024;

/**
 * Read an .xlsx or a CSV / TSV / TXT list in the browser, without sending the file anywhere:
 * only the names of the chosen column are sent to the server.
 */
export async function readSpreadsheet(file: File): Promise<Spreadsheet[]> {
    if (file.size > MAX_FILE_BYTES) {
        throw new SpreadsheetError('too_large');
    }

    if (/\.xlsx$/i.test(file.name)) {
        return readXlsx(await file.arrayBuffer());
    }

    if (/\.(csv|tsv|txt)$/i.test(file.name)) {
        return [{ name: file.name, rows: readCsv(await file.text()) }];
    }

    throw new SpreadsheetError('unsupported');
}

function elements(node: Document | Element, tag: string): Element[] {
    return Array.from(node.getElementsByTagNameNS('*', tag));
}

function parseXml(text: string | null): Document {
    const document = new DOMParser().parseFromString(
        text ?? '',
        'application/xml',
    );

    if (text === null || elements(document, 'parsererror').length > 0) {
        throw new SpreadsheetError('damaged');
    }

    return document;
}

type ZipReader = (name: string) => Promise<string | null>;

/** The entries of a ZIP archive, from its central directory; stored and deflated entries only. */
function unzip(buffer: ArrayBuffer): ZipReader {
    const bytes = new Uint8Array(buffer);
    const view = new DataView(buffer);
    let end = -1;

    for (
        let position = bytes.length - 22;
        position >= Math.max(0, bytes.length - 65557);
        position--
    ) {
        if (view.getUint32(position, true) === 0x06054b50) {
            end = position;
            break;
        }
    }

    if (end < 0) {
        throw new SpreadsheetError('not_xlsx');
    }

    const count = view.getUint16(end + 10, true);

    if (count === 0xffff) {
        throw new SpreadsheetError('zip64');
    }

    const entries = new Map<
        string,
        { method: number; size: number; raw: number; offset: number }
    >();
    let position = view.getUint32(end + 16, true);

    for (let index = 0; index < count; index++) {
        if (view.getUint32(position, true) !== 0x02014b50) {
            throw new SpreadsheetError('damaged');
        }

        const nameLength = view.getUint16(position + 28, true);
        const name = new TextDecoder().decode(
            bytes.slice(position + 46, position + 46 + nameLength),
        );

        entries.set(name, {
            method: view.getUint16(position + 10, true),
            size: view.getUint32(position + 20, true),
            raw: view.getUint32(position + 24, true),
            offset: view.getUint32(position + 42, true),
        });
        position +=
            46 +
            nameLength +
            view.getUint16(position + 30, true) +
            view.getUint16(position + 32, true);
    }

    return async (name) => {
        const entry = entries.get(name);

        if (entry === undefined) {
            return null;
        }

        if (
            entry.raw > MAX_ENTRY_BYTES ||
            view.getUint32(entry.offset, true) !== 0x04034b50
        ) {
            throw new SpreadsheetError('damaged');
        }

        const start =
            entry.offset +
            30 +
            view.getUint16(entry.offset + 26, true) +
            view.getUint16(entry.offset + 28, true);
        let data: Uint8Array = bytes.slice(start, start + entry.size);

        if (entry.method === 8) {
            if (typeof DecompressionStream === 'undefined') {
                throw new SpreadsheetError('browser');
            }

            data = new Uint8Array(
                await new Response(
                    new Blob([data as BlobPart])
                        .stream()
                        .pipeThrough(new DecompressionStream('deflate-raw')),
                ).arrayBuffer(),
            );
        } else if (entry.method !== 0) {
            throw new SpreadsheetError('damaged');
        }

        return new TextDecoder().decode(data);
    };
}

function resolvePath(base: string, target: string): string {
    const parts = (
        target.startsWith('/') ? target.slice(1) : `${base}/${target}`
    ).split('/');
    const path: string[] = [];

    for (const part of parts) {
        if (part === '..') {
            path.pop();
        } else if (part && part !== '.') {
            path.push(part);
        }
    }

    return path.join('/');
}

async function readXlsx(buffer: ArrayBuffer): Promise<Spreadsheet[]> {
    const read = unzip(buffer);
    const workbook = parseXml(await read('xl/workbook.xml'));
    const relations = new Map(
        elements(
            parseXml(await read('xl/_rels/workbook.xml.rels')),
            'Relationship',
        ).map((relation) => [
            relation.getAttribute('Id'),
            relation.getAttribute('Target'),
        ]),
    );
    const sharedXml = await read('xl/sharedStrings.xml');
    const strings =
        sharedXml === null
            ? []
            : elements(parseXml(sharedXml), 'si').map((item) =>
                  elements(item, 't')
                      .map((text) => text.textContent)
                      .join(''),
              );
    const sheets: Spreadsheet[] = [];

    for (const sheet of elements(workbook, 'sheet')) {
        const id =
            sheet.getAttribute('r:id') ??
            sheet.getAttributeNS(
                'http://schemas.openxmlformats.org/officeDocument/2006/relationships',
                'id',
            );
        const target = relations.get(id);

        if (!target) {
            continue;
        }

        const path = resolvePath('xl', target);
        const text = path.includes('worksheets/') ? await read(path) : null;

        if (text === null) {
            continue;
        }

        const rows: SpreadsheetRow[] = [];

        for (const row of elements(parseXml(text), 'row')) {
            const cells: string[] = [];
            let next = 0;

            for (const cell of elements(row, 'c')) {
                const column = (cell.getAttribute('r') ?? '').match(
                    /^[A-Z]+/i,
                )?.[0];
                const index = column
                    ? column
                          .toUpperCase()
                          .split('')
                          .reduce(
                              (sum, letter) =>
                                  sum * 26 + letter.charCodeAt(0) - 64,
                              0,
                          ) - 1
                    : next;
                next = index + 1;

                if (index > 1023) {
                    continue;
                }

                const type = cell.getAttribute('t');
                let value = elements(cell, 'v')[0]?.textContent ?? '';

                if (type === 's') {
                    value = strings[Number(value)] ?? '';
                } else if (type === 'inlineStr') {
                    value = elements(cell, 't')
                        .map((part) => part.textContent)
                        .join('');
                } else if (type === 'e') {
                    value = '';
                }

                cells[index] = value;
            }

            if (cells.some((cell) => String(cell ?? '').trim() !== '')) {
                rows.push({
                    row: Number(row.getAttribute('r')) || rows.length + 1,
                    cells,
                });
            }
        }

        sheets.push({ name: sheet.getAttribute('name') ?? '', rows });
    }

    if (sheets.length === 0) {
        throw new SpreadsheetError('no_sheets');
    }

    return sheets;
}

/** A CSV, TSV or plain list; the separator is guessed from the first line. */
export function readCsv(source: string): SpreadsheetRow[] {
    const text = source.replace(/^﻿/, '');
    const first = text.split(/\r?\n/)[0];
    const separator = first.includes('\t')
        ? '\t'
        : first.includes(';')
          ? ';'
          : first.includes(',')
            ? ','
            : '\t';
    const rows: SpreadsheetRow[] = [];
    let cells: string[] = [];
    let value = '';
    let quoted = false;

    for (let index = 0; index < text.length; index++) {
        const char = text[index];

        if (char === '"') {
            if (quoted && text[index + 1] === '"') {
                value += '"';
                index++;
            } else {
                quoted = !quoted;
            }
        } else if (!quoted && char === separator) {
            cells.push(value);
            value = '';
        } else if (!quoted && (char === '\n' || char === '\r')) {
            if (char === '\r' && text[index + 1] === '\n') {
                index++;
            }

            cells.push(value);
            rows.push({ row: rows.length + 1, cells });
            cells = [];
            value = '';
        } else {
            value += char;
        }
    }

    if (value || cells.length) {
        cells.push(value);
        rows.push({ row: rows.length + 1, cells });
    }

    return rows;
}

/** Text for an XML attribute or element, without the control characters XML forbids. */
function escapeXml(value: string | number): string {
    return String(value)
        .split('')
        .filter((char) => {
            const code = char.charCodeAt(0);

            return code >= 32 || code === 9 || code === 10 || code === 13;
        })
        .join('')
        .replace(
            /[&<>"']/g,
            (char) =>
                ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#39;',
                })[char] ?? char,
        );
}

function crc32(bytes: Uint8Array): number {
    let crc = 0xffffffff;

    for (const byte of bytes) {
        crc ^= byte;

        for (let bit = 0; bit < 8; bit++) {
            crc = (crc >>> 1) ^ (crc & 1 ? 0xedb88320 : 0);
        }
    }

    return (crc ^ 0xffffffff) >>> 0;
}

/** A ZIP archive of stored (uncompressed) text files. */
function zip(files: Record<string, string>): Blob {
    const encoder = new TextEncoder();
    const chunks: Uint8Array[] = [];
    const central: Uint8Array[] = [];
    let offset = 0;

    for (const [name, text] of Object.entries(files)) {
        const nameBytes = encoder.encode(name);
        const data = encoder.encode(text);
        const crc = crc32(data);
        const local = new Uint8Array(30);
        const localView = new DataView(local.buffer);
        localView.setUint32(0, 0x04034b50, true);
        localView.setUint16(4, 20, true);
        localView.setUint32(14, crc, true);
        localView.setUint32(18, data.length, true);
        localView.setUint32(22, data.length, true);
        localView.setUint16(26, nameBytes.length, true);
        chunks.push(local, nameBytes, data);

        const header = new Uint8Array(46);
        const headerView = new DataView(header.buffer);
        headerView.setUint32(0, 0x02014b50, true);
        headerView.setUint16(4, 20, true);
        headerView.setUint16(6, 20, true);
        headerView.setUint32(16, crc, true);
        headerView.setUint32(20, data.length, true);
        headerView.setUint32(24, data.length, true);
        headerView.setUint16(28, nameBytes.length, true);
        headerView.setUint32(42, offset, true);
        central.push(header, nameBytes);
        offset += local.length + nameBytes.length + data.length;
    }

    const centralLength = central.reduce((sum, part) => sum + part.length, 0);
    const end = new Uint8Array(22);
    const endView = new DataView(end.buffer);
    const count = Object.keys(files).length;
    endView.setUint32(0, 0x06054b50, true);
    endView.setUint16(8, count, true);
    endView.setUint16(10, count, true);
    endView.setUint32(12, centralLength, true);
    endView.setUint32(16, offset, true);

    return new Blob([...chunks, ...central, end] as BlobPart[], {
        type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    });
}

export type XlsxCell = string | number | null;

/**
 * A one-sheet workbook with a frozen, filterable header row; numbers stay numbers.
 */
export function xlsxBlob(
    sheetName: string,
    rows: XlsxCell[][],
    widths: number[] = [],
): Blob {
    const main = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    const packageRelations =
        'http://schemas.openxmlformats.org/package/2006/relationships';
    const relations =
        'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    const body = rows
        .map(
            (row, rowIndex) =>
                `<row r="${rowIndex + 1}">` +
                row
                    .map((value, column) => {
                        const reference = columnName(column) + (rowIndex + 1);

                        if (value === null || value === '') {
                            return '';
                        }

                        return typeof value === 'number' &&
                            Number.isFinite(value)
                            ? `<c r="${reference}"><v>${value}</v></c>`
                            : `<c r="${reference}" t="inlineStr"><is><t xml:space="preserve">${escapeXml(value)}</t></is></c>`;
                    })
                    .join('') +
                '</row>',
        )
        .join('');
    const columns = widths
        .map(
            (width, index) =>
                `<col min="${index + 1}" max="${index + 1}" width="${width}" customWidth="1"/>`,
        )
        .join('');
    const lastCell =
        columnName(Math.max(0, (rows[0]?.length ?? 1) - 1)) + rows.length;

    return zip({
        '[Content_Types].xml': `<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>`,
        '_rels/.rels': `<Relationships xmlns="${packageRelations}"><Relationship Id="rId1" Type="${relations}/officeDocument" Target="xl/workbook.xml"/></Relationships>`,
        'xl/workbook.xml': `<workbook xmlns="${main}" xmlns:r="${relations}"><sheets><sheet name="${escapeXml(sheetName.slice(0, 31))}" sheetId="1" r:id="rId1"/></sheets></workbook>`,
        'xl/_rels/workbook.xml.rels': `<Relationships xmlns="${packageRelations}"><Relationship Id="rId1" Type="${relations}/worksheet" Target="worksheets/sheet1.xml"/></Relationships>`,
        'xl/worksheets/sheet1.xml': `<worksheet xmlns="${main}"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>${columns ? `<cols>${columns}</cols>` : ''}<sheetData>${body}</sheetData><autoFilter ref="A1:${lastCell}"/></worksheet>`,
    });
}

export function downloadBlob(filename: string, blob: Blob): void {
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = filename;
    link.click();
    setTimeout(() => URL.revokeObjectURL(link.href), 2000);
}

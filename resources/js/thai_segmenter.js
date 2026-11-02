/**
 * ระบบประมวลผลตัดคำภาษาไทย (Thai Word Segmentation with Zero-Width Space)
 * ใช้สำหรับแทรกจุดตัดคำล่องหน (\u200B) เพื่อแก้ปัญหาการจัดหน้าใน OnlyOffice Docs
 */

import fs from 'fs';
import process from 'process';

const segmenter = new Intl.Segmenter('th', { granularity: 'word' });

function segmentThai(text) {
    if (!text || !/[\u0E00-\u0E7F]/.test(text)) {
        return text;
    }

    // ล้าง \u200B เดิมออกก่อนเพื่อป้องกันการใส่ซ้ำซ้อน
    const cleaned = text.replace(/\u200B/g, '');
    const segments = Array.from(segmenter.segment(cleaned));
    let result = '';

    for (let i = 0; i < segments.length; i++) {
        const seg = segments[i].segment;
        result += seg;

        if (i < segments.length - 1) {
            const next = segments[i + 1].segment;
            // แทรก \u200B ระหว่างคำภาษาไทยที่ติดกันโดยไม่มีการเคาะวรรค
            if (/[\u0E00-\u0E7F]/.test(seg) && /[\u0E00-\u0E7F]/.test(next) && !/\s/.test(seg) && !/\s/.test(next)) {
                result += '\u200B';
            }
        }
    }

    return result;
}

// รับ input จากไฟล์ JSON หรือ CLI argument
const inputFile = process.argv[2];
const outputFile = process.argv[3];

if (inputFile && outputFile && fs.existsSync(inputFile)) {
    try {
        const inputData = JSON.parse(fs.readFileSync(inputFile, 'utf8'));
        let outputData;

        if (Array.isArray(inputData)) {
            outputData = inputData.map(segmentThai);
        } else if (typeof inputData === 'string') {
            outputData = segmentThai(inputData);
        } else if (typeof inputData === 'object' && inputData !== null) {
            outputData = {};
            for (const key in inputData) {
                outputData[key] = segmentThai(inputData[key]);
            }
        }

        fs.writeFileSync(outputFile, JSON.stringify(outputData), 'utf8');
        process.exit(0);
    } catch (e) {
        console.error("Error processing segmentation:", e);
        process.exit(1);
    }
} else if (process.argv[2]) {
    // Single string mode for testing
    console.log(segmentThai(process.argv[2]));
}

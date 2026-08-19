/**
 * 解析申诉 verdict_detail（可能是 JSON 元数据或纯文本）
 */
export function parseVerdictMeta(raw) {
  if (!raw) return { text: '', meta: null }
  if (typeof raw === 'object' && raw !== null) {
    return {
      text: raw.admin_detail || '',
      meta: raw
    }
  }
  const str = String(raw)
  try {
    const parsed = JSON.parse(str)
    if (parsed && typeof parsed === 'object') {
      return {
        text: parsed.admin_detail || '',
        meta: parsed
      }
    }
  } catch {
    // legacy plain text / original_status:N
  }
  if (str.startsWith('original_status:')) {
    return {
      text: '',
      meta: { original_status: Number(str.slice('original_status:'.length)) || null }
    }
  }
  return { text: str, meta: null }
}

export function formatVerdictDetail(raw) {
  const { text, meta } = parseVerdictMeta(raw)
  if (text) return text
  if (meta?.is_compensate_claim) return '找回包赔申请（待/已裁决）'
  return text || (raw && typeof raw === 'string' && !raw.startsWith('{') ? raw : '')
}

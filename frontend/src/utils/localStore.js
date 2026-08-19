/**
 * 本地购物车 / 浏览历史（MVP，不落库）
 */
const CART_KEY = 'cart_items'
const HISTORY_KEY = 'browse_history'
const MAX_HISTORY = 50
const MAX_CART = 30

function readJson(key, fallback) {
  try {
    const raw = localStorage.getItem(key)
    if (!raw) return fallback
    const parsed = JSON.parse(raw)
    return Array.isArray(parsed) ? parsed : fallback
  } catch {
    return fallback
  }
}

function writeJson(key, value) {
  localStorage.setItem(key, JSON.stringify(value))
  window.dispatchEvent(new CustomEvent('local-store-updated', { detail: { key } }))
}

export function getCartItems() {
  return readJson(CART_KEY, [])
}

export function getCartCount() {
  return getCartItems().length
}

export function addToCart(account) {
  if (!account?.id) return { ok: false, message: '账号无效' }
  const list = getCartItems()
  if (list.some((i) => i.id === account.id)) {
    return { ok: false, message: '购物车中已有该账号' }
  }
  if (list.length >= MAX_CART) {
    return { ok: false, message: `购物车最多 ${MAX_CART} 件` }
  }
  list.unshift({
    id: account.id,
    title: account.title || `${account.game_name || ''} · ${account.server_name || ''}`,
    game_name: account.game_name,
    server_name: account.server_name,
    rank: account.rank,
    price: account.price,
    cover_image: account.cover_image,
    inspect_status: account.inspect_status,
    added_at: new Date().toISOString()
  })
  writeJson(CART_KEY, list)
  return { ok: true, message: '已加入购物车', count: list.length }
}

export function saveCartItems(items) {
  writeJson(CART_KEY, items)
}

export function getBrowseHistory() {
  return readJson(HISTORY_KEY, [])
}

export function addBrowseHistory(account) {
  if (!account?.id) return
  let list = getBrowseHistory().filter((i) => i.id !== account.id)
  list.unshift({
    id: account.id,
    title: account.title || `${account.game_name || ''} · ${account.server_name || ''}`,
    game_name: account.game_name,
    server_name: account.server_name,
    rank: account.rank,
    price: account.price,
    cover_image: account.cover_image,
    inspect_status: account.inspect_status,
    view_time: new Date().toISOString()
  })
  if (list.length > MAX_HISTORY) list = list.slice(0, MAX_HISTORY)
  writeJson(HISTORY_KEY, list)
}

export function saveBrowseHistory(items) {
  writeJson(HISTORY_KEY, items)
}

export function clearBrowseHistory() {
  localStorage.removeItem(HISTORY_KEY)
  window.dispatchEvent(new CustomEvent('local-store-updated', { detail: { key: HISTORY_KEY } }))
}

export { CART_KEY, HISTORY_KEY }

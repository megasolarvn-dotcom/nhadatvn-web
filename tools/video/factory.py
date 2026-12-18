#!/usr/bin/env python3
"""Xưởng video NHADATVN – dựng video dọc 1080x1920 cho tin đăng rồi (tuỳ chọn) đăng lên kênh YouTube của web.

Cách dùng (chạy trong phiên Claude Code có proxy gắn khóa trợ lý cho nhadatvn.vn):
  python3 tools/video/factory.py --list                 # xem tin chờ làm video
  python3 tools/video/factory.py --id 463 --out /tmp/v  # chỉ dựng video (không đăng)
  python3 tools/video/factory.py --auto --upload        # dựng + đăng các tin còn lượt hôm nay

Chỉ dùng tin web cho phép (tin của quản trị hoặc chủ tin đã đồng ý dùng ảnh làm video).
Không đưa SĐT/tên chủ vào video. Số liệu giá chỉ hiện khi giá không cao hơn khu vực quá 30%.
Cần: python3 (numpy, pillow, qrcode), node + playwright (Chromium có sẵn), ffmpeg.
"""
import argparse, html, json, math, os, re, shutil, subprocess, sys, time, urllib.request, wave
SITE = 'https://nhadatvn.vn'
API = SITE + '/wp-json/ndvn-agent/v1'
KEYH = 'X-Ndvn-Agent-Key: ' + os.environ.get('NDVN_AGENT_KEY', 'proxy-injected')
HERE = os.path.dirname(os.path.abspath(__file__))
CA = '/root/.ccr/ca-bundle.crt'
FPS = 30


def curl(args, timeout=120):
    r = subprocess.run(['curl', '-sS', '-m', str(timeout)] + args, capture_output=True)
    if r.returncode:
        raise RuntimeError('curl lỗi: ' + r.stderr.decode()[:300])
    return r.stdout


def api(method, path, form=None, files=None, timeout=120):
    a = ['-H', KEYH, '-X', method, API + path]
    for k, v in (form or {}).items():
        a += ['--form-string', f'{k}={v}']
    for k, v in (files or {}).items():
        a += ['-F', f'{k}=@{v}']
    out = curl(a, timeout)
    try:
        return json.loads(out)
    except Exception:
        raise RuntimeError('API trả về lạ: ' + out[:300].decode(errors='replace'))


def fetch(url, dest=None, timeout=40):
    import ssl
    ctx = ssl.create_default_context(cafile=CA) if os.path.exists(CA) else None
    req = urllib.request.Request(url, headers={'User-Agent': 'NHADATVN-video-factory/1.0'})
    data = urllib.request.urlopen(req, timeout=timeout, context=ctx).read()
    if dest:
        open(dest, 'wb').write(data)
    return data


# ---------- bản đồ ----------
def px(lat, lng, z):
    n = 256 * 2 ** z
    s = math.sin(math.radians(lat))
    return (lng + 180) / 360 * n, (0.5 - math.log((1 + s) / (1 - s)) / (4 * math.pi)) * n


def map_crop(lat, lng, z, W, H, tiles, dest):
    from PIL import Image
    cx, cy = px(lat, lng, z)
    x0, y0 = cx - W / 2, cy - H / 2
    tx0, ty0, tx1, ty1 = int(x0 // 256), int(y0 // 256), int((x0 + W) // 256), int((y0 + H) // 256)
    big = Image.new('RGB', ((tx1 - tx0 + 1) * 256, (ty1 - ty0 + 1) * 256), 'white')
    for tx in range(tx0, tx1 + 1):
        for ty in range(ty0, ty1 + 1):
            f = os.path.join(tiles, f'{z}_{tx}_{ty}.png')
            if not os.path.exists(f):
                fetch(f'{SITE}/?ndvn-tile={z}/{tx}/{ty}', f)
                time.sleep(0.08)
            try:
                big.paste(Image.open(f).convert('RGB'), ((tx - tx0) * 256, (ty - ty0) * 256))
            except Exception:
                pass
    ox, oy = int(x0 - tx0 * 256), int(y0 - ty0 * 256)
    big.crop((ox, oy, ox + W, oy + H)).save(dest)
    return {'z': z, 'src': os.path.basename(dest), 'w': W, 'h': H}


# ---------- chữ ----------
def short(s, n):
    s = re.sub(r'[ \t\r\n]+', ' ', str(s or '')).strip(' ')
    if len(s) <= n:
        return s
    s = s[:n].rsplit(' ', 1)[0].rstrip(' ,.;:-–')
    return s + '…'


def num(v):
    v = float(v or 0)
    return (f'{v:.2f}'.rstrip('0').rstrip('.')).replace('.', ',')


def money(v):
    v = float(v or 0)
    if v >= 1e9:
        return num(round(v / 1e9, 2)) + ' tỷ'
    if v >= 1e6:
        return num(round(v / 1e6, 1)) + ' triệu'
    return f'{int(v):,}'.replace(',', '.') + ' đ'


def place_short(d):
    w = re.sub(r'^Phường\s+', 'P. ', d.get('ward') or '')
    w = re.sub(r'^Xã\s+', 'Xã ', w)
    p = d.get('province') or ''
    if p in ('Hồ Chí Minh', 'Hà Nội', 'Đà Nẵng', 'Hải Phòng', 'Cần Thơ', 'Huế'):
        p = 'TP. ' + p
    return ' · '.join([x for x in (w, p) if x])


def market(page):
    """Đọc ô 'Giá thị trường khu vực' của trang tin (số liệu công khai)."""
    m = re.search(r'<section class="nd-market-widget.*?</section>', page, re.S)
    if not m:
        return None
    t = m.group(0)
    txt = lambda s: html.unescape(re.sub(r'<[^>]+>', ' ', s)).strip()
    mine = re.search(r'<div class="(?:is-land|ndvl-mine)[^"]*"><small>(.*?)</small><b>(.*?)</b>', t)
    cmp = re.search(r'<div class="ndvl-cmp"><small>(.*?)</small><b>(.*?)</b>(?:<em>(.*?)</em>)?', t)
    ver = re.search(r'<p class="nd-mw-cmp[^"]*">(.*?)</p>', t)
    if not (mine and cmp):
        return None
    v = txt(ver.group(1)) if ver else ''
    hi = re.search(r'Cao hơn\s*(\d+)%', v)
    if hi and int(hi.group(1)) > 30:
        return None  # giá cao hơn khu vực nhiều → không đưa so sánh vào video
    val = lambda s: float(re.sub(r'[^\d,]', '', s).replace(',', '.') or 0) * (1000 if 'tỷ' in s else 1)
    a, b = val(txt(mine.group(2))), val(txt(cmp.group(2)))
    if not a or not b:
        return None
    mx = max(a, b)
    return {'head': txt(mine.group(2)), 'headsub': txt(mine.group(1)),
            'bars': [['Tin này', txt(mine.group(2)), round(a / mx * 100, 1), 'linear-gradient(90deg,#00b3a4,#008e83)'],
                     [txt(cmp.group(1)), txt(cmp.group(2)), round(b / mx * 100, 1), '#9aa9b8']],
            'verdict': v, 'note': (txt(cmp.group(3)) + ' · ' if cmp.group(3) else '') + 'Tham khảo từ giá rao trên NHADATVN.VN, không phải giá giao dịch.'}


# ---------- nhạc nền (tự tổng hợp, không bản quyền) – mỗi tin một bản riêng ----------
STYLES = [  # tên, nhịp (bpm), tiếng hợp âm, tiếng rải, kiểu trống
    ('Nhẹ nhàng', (78, 90), 'pad', 'bell', 'soft'),
    ('Tươi sáng', (100, 116), 'pad', 'pluck', 'pop'),
    ('Sang trọng', (72, 84), 'pad', 'piano', 'none'),
    ('Năng động', (108, 124), 'saw', 'pluck', 'pop'),
    ('Ấm áp', (84, 96), 'organ', 'piano', 'soft'),
    ('Hiện đại', (92, 104), 'saw', 'bell', 'hat'),
    ('Thư thái', (70, 80), 'organ', 'bell', 'none'),
    ('Lạc quan', (96, 110), 'pad', 'piano', 'hat'),
]
PROGS = [[0, 7, 9, 5], [0, 5, 7, 5], [9, 5, 0, 7], [0, 9, 5, 7], [0, 4, 5, 7], [5, 7, 0, 0], [0, 7, 5, 7], [0, 5, 9, 7]]
ARPS = [[0, 1, 2, 1, 0, 1, 2, 3], [0, 2, 1, 2, 0, 2, 1, 3], [2, 1, 0, 1, 2, 1, 0, 3], [0, 1, 2, 3, 2, 1, 2, 1], [0, 2, 3, 2, 1, 2, 3, 2]]


def music_style(seed):
    import random
    import hashlib
    r = random.Random(hashlib.md5(f'nhac-{seed}'.encode()).hexdigest())
    st = STYLES[r.randrange(len(STYLES))]
    return {'name': st[0], 'bpm': r.randint(*st[1]), 'chord': st[2], 'lead': st[3], 'drum': st[4],
            'key': r.randrange(12) - 5, 'prog': PROGS[r.randrange(len(PROGS))], 'arp': ARPS[r.randrange(len(ARPS))],
            'oct': r.choice([0, 0, 12]), 'half': r.random() < .5}


def music(path, secs, sr=44100, seed=0):
    import numpy as np
    S = music_style(seed)
    n = int(secs * sr)
    t = np.arange(n) / sr
    out = np.zeros(n)
    beat = 60 / S['bpm']
    bar = beat * 4
    f = lambda m: 440 * 2 ** ((m - 69) / 12)
    root = 60 + S['key']

    def triad(deg):  # hợp âm trưởng/thứ theo bậc trong giọng trưởng
        minor = deg in (2, 4, 9, 11)
        return [root + deg, root + deg + (3 if minor else 4), root + deg + 7]

    def tone(kind, hz, tt):
        ph = 2 * np.pi * hz * tt
        if kind == 'pad':
            return np.sin(ph) + .5 * np.sin(ph * 1.003) + .25 * np.sin(2 * ph)
        if kind == 'saw':
            return sum(np.sin(k * ph) / k for k in range(1, 7)) * .6
        if kind == 'organ':
            return np.sin(ph) + .5 * np.sin(2 * ph) + .3 * np.sin(3 * ph) + .2 * np.sin(4 * ph)
        if kind == 'bell':
            return np.sin(ph + 1.6 * np.sin(3.5 * ph) * np.exp(-tt * 4))
        if kind == 'piano':
            return (np.sin(ph) + .45 * np.sin(2 * ph) + .2 * np.sin(3 * ph)) * (1 + .3 * np.exp(-tt * 20))
        return sum(np.sin(k * ph) * np.exp(-tt * 3 * k) / k for k in range(1, 6))  # pluck

    def hit(st, ln, sig, g):
        st = int(st); ln = min(int(ln), n - st)
        if ln > 0:
            out[st:st + ln] += g * sig(np.arange(ln) / sr)

    rng = np.random.default_rng(int(seed))
    noise = rng.standard_normal(int(.2 * sr))
    for i in range(int(secs / bar) + 1):
        ch = triad(S['prog'][i % 4])
        s, e = int(i * bar * sr), min(n, int((i + 1) * bar * sr))
        if s >= n:
            break
        tt = t[s:e] - i * bar
        env = np.minimum(1, tt / .5) * np.minimum(1, (bar - tt) / .3)
        for m in ch:
            out[s:e] += .045 * env * tone(S['chord'], f(m - 12), tt)
        out[s:e] += .09 * np.minimum(1, tt / .05) * np.exp(-tt * 1.2) * np.sin(2 * np.pi * f(ch[0] - 24) * tt)  # bè trầm
        if S['half']:
            hit(s + 2 * beat * sr, 2 * beat * sr, lambda x: np.minimum(1, x / .05) * np.exp(-x * 1.2) * np.sin(2 * np.pi * f(ch[2] - 24) * x), .07)
        notes = ch + [ch[0] + 12]
        for k in range(8):  # rải hợp âm
            m = notes[S['arp'][k]] + 12 + S['oct']
            hit(s + k * beat / 2 * sr, .5 * sr, lambda x, m=m: np.exp(-x * 5) * tone(S['lead'], f(m), x), .055)
        dr = S['drum']
        for k in range(4):
            b0 = s + k * beat * sr
            if dr in ('soft', 'pop') or (dr == 'hat' and k % 2 == 0):
                hit(b0, .18 * sr, lambda x: np.exp(-x * 22) * np.sin(2 * np.pi * (52 + 70 * np.exp(-x * 30)) * x), .16 if dr == 'pop' else .11)
            if dr == 'pop' and k % 2 == 1:
                hit(b0, .15 * sr, lambda x: np.exp(-x * 25) * noise[:len(x)], .05)
            if dr in ('pop', 'hat'):
                hit(b0 + beat / 2 * sr, .05 * sr, lambda x: np.exp(-x * 90) * noise[:len(x)], .035)
    fade = np.minimum(1, np.minimum(t / 1.0, (secs - t) / 2.0))
    out *= fade
    out = out / (np.max(np.abs(out)) + 1e-9) * 0.5
    d = (out * 32767).astype(np.int16)
    with wave.open(path, 'w') as w:
        w.setnchannels(1); w.setsampwidth(2); w.setframerate(sr); w.writeframes(d.tobytes())
    return S['name']


# ---------- giao diện: mỗi tin một bộ màu, kiểu chuyển cảnh, bố cục riêng ----------
THEMES = [  # tên, màu nhấn, màu nền tối, màu nhấn phụ, sắc nền
    ('Xanh ngọc', '#008e83', '#0c243d', '#ffb703', '#0f5c63'),
    ('Xanh biển', '#1769d1', '#0b1f3f', '#ffc94a', '#14528f'),
    ('Hoàng hôn', '#e2652b', '#2a1622', '#ffd166', '#7a2e2a'),
    ('Rừng xanh', '#2f8f46', '#0f2418', '#f4c542', '#1f5c35'),
    ('Hoàng gia', '#6a43c7', '#1a1236', '#ffcf5a', '#3d2a7a'),
    ('Đỏ rượu', '#b3263e', '#24101a', '#ffd38a', '#6b1d33'),
    ('Đồng ánh kim', '#b7792b', '#1d1a17', '#ffe08a', '#5a4024'),
]
TRANS = ['fade', 'circle', 'wipe', 'diag', 'up', 'zoom']
KB = ['in', 'out', 'left', 'right', 'up']


def look(seed):
    import random
    import hashlib
    r = random.Random(hashlib.md5(f'giaodien-{seed}'.encode()).hexdigest())
    th = THEMES[r.randrange(len(THEMES))]
    tr = r.sample(TRANS, 3)
    return {'name': th[0] + ' · ' + '/'.join(tr), 'theme': list(th[1:]), 'trans': tr,
            'hook': r.choice(['left', 'center', 'panel']), 'photo': r.choice(['contain', 'frame', 'split']),
            'kb': [r.choice(KB) for _ in range(12)]}


# ---------- giọng đọc ----------
ABBR = [(r'\bCHDV\b', 'căn hộ dịch vụ'), (r'\bHXH\b', 'hẻm xe hơi'), (r'\bSHR\b', 'sổ hồng riêng'), (r'\bMT\b', 'mặt tiền'), (r'\bPN\b', 'phòng ngủ'),
        (r'\bWC\b', 'vệ sinh'), (r'\bKDC\b', 'khu dân cư'), (r'\bKCN\b', 'khu công nghiệp'), (r'\bTP\.?\s*', 'thành phố '), (r'\bTX\.?\s*', 'thị xã '),
        (r'(?i)\btp\.?\s*hcm\b', 'thành phố Hồ Chí Minh'), (r'\bQ\.\s*', 'quận '), (r'\bP\.\s*', 'phường '), (r'\bHCM\b', 'Hồ Chí Minh'), (r'\bBĐS\b', 'bất động sản'), (r'\bCC\b', 'chung cư')]


def speak(s):
    """Chuẩn hóa chữ cho máy đọc tự nhiên: viết tắt, đơn vị, ký hiệu."""
    s = str(s or '')
    s = re.sub(r'[\U0001F000-\U0001FFFF\u2600-\u27BF\uFE0F📍]', ' ', s)
    for a, b in ABBR:
        s = re.sub(a, b, s)
    s = re.sub(r'(\d)\s*[x×]\s*(\d)', r'\1 nhân \2', s)
    s = re.sub(r'(\d)\s*(?:m²|m2)?\s*[-–]\s*(\d)', r'\1 đến \2', s)
    s = re.sub(r'/\s*(?:m²|m2)\b', ' một mét vuông', s)
    s = re.sub(r'm²|(?<=\d)m2\b|\bm2\b', ' mét vuông', s)
    s = re.sub(r'(\d)\s*km\b', r'\1 ki lô mét', s)
    s = re.sub(r'(\d)\s*m\b', r'\1 mét', s)
    s = re.sub(r'/\s*tháng', ' một tháng', s)
    s = re.sub(r'≈\s*', 'khoảng ', s)
    s = re.sub(r'(\d)\.(\d{3})(?!\d)', r'\1\2', s)  # 1.500 → 1500
    s = re.sub(r'\.{2,}', '.', s)
    s = s.replace('–', ', ').replace(' - ', ', ').replace('…', '.').replace('·', ',').replace('&', 'và')
    s = re.sub(r'nhadatvn\.vn', 'nhà đất vê en chấm vê en', s, flags=re.I)
    s = re.sub(r'NHADATVN', 'Nhà Đất V N', s)
    s = re.sub(r'\s+([,.])', r'\1', re.sub(r'\s+', ' ', s)).strip(' ,')
    return s


def voice_script(d, D, rent):
    """Lời đọc cho từng cảnh (khớp thứ tự cảnh trong template). Không có SĐT, tên chủ."""
    v = {}
    tx = (d.get('transaction') or 'Bán').strip().lower()
    pv = d.get('province') or ''
    if pv in ('Hồ Chí Minh', 'Hà Nội', 'Đà Nẵng', 'Hải Phòng', 'Cần Thơ', 'Huế'):
        pv = 'thành phố ' + pv
    wd_ = re.sub(r'^(Phường|Xã|Thị trấn)\b', lambda m: m.group(1).lower(), d.get('ward') or '')
    place = ', '.join(x for x in [wd_, pv] if x)
    head = D['headline'].rstrip('…')
    v['hook'] = f"{tx.capitalize()} {head[:1].lower() + head[1:]}" + (f", tại {place}" if place and place.lower() not in head.lower() else '') + (f". Giá {d['price']}." if d.get('price') else '.')
    if D.get('maps'):
        a = short(d.get('address'), 60)
        v['fly'] = 'Cùng xem vị trí trên bản đồ' + (f': {a}' if a else (f', thuộc {place}' if place else '')) + '.'
    sp = []
    if d.get('area'):
        sp.append(f"diện tích {num(d['area'])} m²" + (f", ngang {num(d['width'])} m, dài {num(d['length'])} m" if 'Ngang' in (D['cards'][0][2] if D['cards'] else '') else ''))
    if d.get('frontage'):
        sp.append(f"mặt tiền {num(d['frontage'])} m")
    if d.get('road_width'):
        sp.append(f"đường trước nhà rộng {num(d['road_width'])} m")
    if d.get('floors'):
        sp.append(f"{int(d['floors'])} tầng")
    if d.get('bedrooms'):
        sp.append(f"{int(d['bedrooms'])} phòng ngủ")
    if d.get('legal'):
        sp.append('pháp lý ' + d['legal'].lower())
    if sp and D.get('cards'):
        v['spec'] = 'Thông tin chính: ' + ', '.join(sp) + '.'
    for i, p in enumerate(D.get('photos') or []):
        if p.get('cap') and not re.match(r'\s*(địa chỉ|vị trí|liên hệ)', p['cap'], re.I):
            v['ph' + str(i)] = p['cap'].rstrip('….,;: ') + '.'
    if D.get('nb'):
        ps = D['nb']['pois'][:3]
        v['nb'] = 'Xung quanh có ' + '; '.join(f"{p['name']} cách {p['dist']}" for p in ps) + '.'
    if D.get('mkt'):
        m = D['mkt']
        v['mk'] = f"So với khu vực, {m['bars'][1][0].lower()} khoảng {m['bars'][1][1]}." + (f" {m['verdict']}." if m.get('verdict') else '')
    v['cta'] = f"Xem thêm hình ảnh, bản đồ và liên hệ chính chủ tại nhadatvn.vn, mã tin {d['id']}. Đăng tin miễn phí."
    return {k: re.sub(r'\s+', ' ', x).strip() for k, x in v.items() if x}  # chữ hiển thị; speak() chuẩn hóa lúc đọc


def mp3_secs(f):
    r = subprocess.run(['ffprobe', '-v', 'error', '-show_entries', 'format=duration', '-of', 'default=nw=1:nk=1', f], capture_output=True, text=True)
    return float(r.stdout.strip() or 0)


def voices(D, wd):
    """Đọc lời từng cảnh qua web (khóa Google của chủ web giữ trên web). Không có khóa → video chỉ có nhạc."""
    import base64
    st = api('GET', '/yt-status')
    if not st.get('voice'):
        print('  (chưa bật giọng đọc trong Điều hành → YouTube – video chỉ có nhạc nền)')
        return {}
    out = {}
    for k, text in D.get('vt', {}).items():
        r = api('POST', '/yt-tts', {'text': speak(text)})
        if not r.get('audio'):
            print('  bỏ giọng đọc:', r.get('message') or r)
            return {}
        f = os.path.join(wd, f'vo_{k}.mp3')
        open(f, 'wb').write(base64.b64decode(r['audio']))
        out[k] = {'file': f, 'secs': round(mp3_secs(f), 2)}
    return out


# ---------- dựng ----------
def build(d, wd, fmt='ngang'):
    H = fmt == 'ngang'  # ngang 1920x1080 (video thường) | doc 1080x1920 (Shorts)
    from PIL import Image
    import qrcode
    os.makedirs(wd, exist_ok=True)
    tiles = os.path.join(wd, 'tiles'); os.makedirs(tiles, exist_ok=True)
    imgs = []
    ok = [x for x in d['images'] if not re.search(r'(^|[-_/])(giayto|so-?do|so-?hong|cccd|cmnd|gcn)[-_.]|-che[.-]', x.lower())]
    aerial = [x for x in ok if re.search(r'flycam|drone|tren-?cao|aerial|toan-?canh', x.lower())]
    ok = aerial[:1] + [x for x in ok if x not in aerial[:1]]  # ảnh flycam (nếu chủ tin có) làm cảnh mở đầu
    for i, u in enumerate(ok[:8]):
        try:
            f = os.path.join(wd, f'img{i}.jpg')
            raw = os.path.join(wd, f'raw{i}')
            fetch(u, raw)
            im = Image.open(raw).convert('RGB'); im.thumbnail((1600, 1600)); im.save(f, quality=90); os.remove(raw)
            imgs.append(os.path.basename(f))
        except Exception as e:
            print('  bỏ ảnh', u, e)
    if len(imgs) < 3:
        raise RuntimeError('Không tải đủ 3 ảnh')
    page = fetch(d['url']).decode('utf-8', 'replace')
    rent = 'thuê' in (d.get('transaction') or '').lower()
    lead = re.split(r'\s+tại\s+|,\s*giá\s+', d.get('lead') or '')[0].strip(' .')
    head = lead if 8 <= len(lead) <= 60 else re.sub(r'\s*[–-]\s*(giá\s*)?[\d,.]+\s*(tỷ|triệu).*$', '', d['title'], flags=re.I)
    ward = re.sub(r'^Phường\s+', 'P. ', d.get('ward') or d.get('province') or '')
    tx = (d.get('transaction') or 'Bán').strip()
    head = re.sub(r'^(Cần bán|Bán|Cho thuê|Cần thuê|Sang nhượng)\s+', '', head, flags=re.I)
    head = (head[:1].upper() + head[1:]).replace(' m²', '\u00a0m²')
    tag = ('🔑 ' if 'thuê' in tx.lower() else '🏷️ ') + tx + (' · ' + short(d['legal'], 22) if d.get('legal') else '')
    D = {'id': d['id'], 'images': imgs, 'tag': tag.upper(), 'headline': short(head, 58), 'place': place_short(d)}
    pm = re.match(r'^([\d.,]+)\s*(.+)$', d.get('price') or '')
    D['price_big'] = [pm.group(1), pm.group(2)] if pm else None
    D['sub_hook'] = short(d.get('lead') or d['title'], 110)
    cards = []
    if d.get('area'):
        cards.append(['📐', num(d['area']) + ' m²', (f"Ngang {num(d['width'])} m × dài {num(d['length'])} m" if d.get('width') and d.get('length') and abs(d['width'] * d['length'] - d['area']) <= 0.35 * d['area'] else 'Diện tích')])
    if d.get('frontage') or d.get('road_width'):
        cards.append(['🛣️', (f"Mặt tiền {num(d['frontage'])} m" if d.get('frontage') else f"Đường {num(d['road_width'])} m"), (f"Đường trước nhà rộng {num(d['road_width'])} m" if d.get('road_width') and d.get('frontage') else ('Chiều ngang mặt tiền' if d.get('frontage') else 'Đường trước nhà'))])
    if d.get('floors') or d.get('bedrooms'):
        cards.append(['🏠', ' · '.join([x for x in [(f"{int(d['floors'])} tầng" if d.get('floors') else ''), (f"{int(d['bedrooms'])} phòng ngủ" if d.get('bedrooms') else '')] if x]), 'Kết cấu'])
    if d.get('legal'):
        cards.append(['📜', short(d['legal'][:1].upper() + d['legal'][1:], 30), 'Pháp lý'])
    if d.get('price'):
        sub = 'Giá thuê' if rent else ('≈ ' + money(d['price_value'] / d['area']) + '/m²' if d.get('price_value') and d.get('area') else 'Giá chào')
        cards.append(['💰', d['price'], sub])
    D['cards'] = cards[:5]
    D['sub_spec'] = short(' · '.join(c[1] for c in cards[:4]), 110)
    caps = [short(x, 95) for x in d.get('details') or [] if len(x) > 12]
    D['photos'] = [{'src': imgs[i], 'cap': caps[(i - 2) % len(caps)] if caps else ''} for i in range(2, min(len(imgs), 6))]
    if d.get('lat') is not None and d.get('lng') is not None:
        lat, lng = d['lat'], d['lng']
        D['maps'] = [map_crop(lat, lng, z, W, H, tiles, os.path.join(wd, f'map{z}.png')) for z, W, H in ([(12, 2200, 1400), (14, 2400, 1600), (16, 3000, 2200), (17, 3200, 2400)] if H else [(12, 1400, 2200), (14, 1600, 2400), (16, 2200, 3000), (17, 2400, 3200)])]
        D['chips'] = [x for x in [place_short(d).replace(' · ', ', '), short(d.get('address'), 44)] if x]
        D['sub_map'] = 'Vị trí: ' + place_short(d).replace(' · ', ', ')
        pois = d.get('nearby') or []
        if len(pois) >= 3:
            # vùng vẽ tiện ích quanh ghim: (cx, cy) và giới hạn dx, dy trên/dưới
            cx, cy, mxx, up, dn = (620, 560, 520, 360, 330) if H else (540, 720, 440, 330, 560)
            fits = lambda p: abs(p['dx']) <= mxx and -up <= p['dy'] <= dn and (not H or cx + p['dx'] < 1180)
            for z in (17, 16, 15, 14, 13):  # zoom gần nhất mà vẫn thấy ít nhất 3 tiện ích (bỏ tiện ích quá xa)
                P = px(lat, lng, z)
                for p in pois:
                    q = px(p['lat'], p['lng'], z)
                    p['dx'], p['dy'] = round(q[0] - P[0], 1), round(q[1] - P[1], 1)
                if sum(1 for p in pois if fits(p)) >= min(3, len(pois)):
                    break
            pois = [p for p in pois if fits(p)]
            if len(pois) >= 3:
                MW, MH = (3200, 2200) if H else (2200, 2400)
                m = map_crop(lat, lng, z, MW, MH, tiles, os.path.join(wd, 'mapnb.png'))
                # ghim ở (cx, cy) màn hình; ảnh bản đồ đặt tâm tại (cx+ox, cy+oy) nên ox=oy=0
                D['nb'] = {'src': m['src'], 'w': MW, 'h': MH, 'cx': cx, 'cy': cy, 'ox': 0, 'oy': 0, 'pois': pois}
                D['sub_nb'] = short('Gần ' + ', '.join(f"{p['cat'].split(' &')[0].lower()} {p['dist']}" for p in pois[:3]), 110)
    mk = None if rent else market(page)
    if mk:
        D['mkt'] = mk
        D['sub_mkt'] = short(mk['verdict'] or ('Giá khu vực: ' + mk['bars'][1][1]), 110)
    D['fmt'] = fmt
    D['var'] = look(d['id'])
    open(os.path.join(wd, 'seed.txt'), 'w').write(str(int(d['id'])))
    open(os.path.join(wd, 'look.txt'), 'w').write(D['var']['name'])
    D['sub_cta'] = 'Quét mã hoặc vào nhadatvn.vn – mã tin ' + str(d['id'])
    qrcode.make(d['url'], border=1).save(os.path.join(wd, 'qr.png'))
    for c in D['cards']:
        c[1] = c[1].replace(' m²', '\u00a0m²').replace(' tỷ', '\u00a0tỷ')
    D['vt'] = voice_script(d, D, rent)
    open(os.path.join(wd, 'data.js'), 'w').write('window.D=' + json.dumps(D, ensure_ascii=False) + ';')
    shutil.copy(os.path.join(HERE, 'template_h.html' if H else 'template.html'), os.path.join(wd, 'v.html'))
    shutil.copy(os.path.join(HERE, '..', '..', 'theme', 'nhadep-ai-theme', 'nhadatvn-logo.png'), os.path.join(wd, 'logo.png'))  # logo thật của web
    open(os.path.join(wd, 'size.txt'), 'w').write('1920x1080' if H else '1080x1920')
    return D


def render(wd, out, workers=4, vo=None):
    js = os.path.join(HERE, 'render.js')
    if vo:  # cảnh dài theo lời đọc
        open(os.path.join(wd, 'vo.js'), 'w').write('window.VO=' + json.dumps({k: v['secs'] for k, v in vo.items()}) + ';')
    plan = json.loads(subprocess.run(['node', js, wd, 'plan'], capture_output=True, text=True, check=True).stdout.strip())
    T = plan['T']
    n = int(T * FPS)
    fr = os.path.join(wd, 'fr'); shutil.rmtree(fr, ignore_errors=True); os.makedirs(fr)
    step = math.ceil(n / workers)
    ps = [subprocess.Popen(['node', js, wd, str(a), str(min(n, a + step))]) for a in range(0, n, step)]
    for p in ps:
        if p.wait():
            raise RuntimeError('Dựng khung hình lỗi')
    seed = int(open(os.path.join(wd, 'seed.txt')).read()) if os.path.exists(os.path.join(wd, 'seed.txt')) else 0
    print('  ♪ Nhạc nền:', music(os.path.join(wd, 'music.wav'), n / FPS, seed=seed), '· Giao diện:', open(os.path.join(wd, 'look.txt')).read() if os.path.exists(os.path.join(wd, 'look.txt')) else '-')
    ins = ['-framerate', str(FPS), '-i', os.path.join(fr, '%05d.jpg'), '-i', os.path.join(wd, 'music.wav')]
    vk = [k for k in (vo or {}) if k in plan['at']]
    if vk:
        flt = ['[1:a]volume=0.32[m]']  # nhạc nhỏ lại khi có giọng
        for i, k in enumerate(vk):
            ins += ['-i', vo[k]['file']]
            ms = int(plan['at'][k] * 1000)
            flt.append(f'[{i + 2}:a]aresample=44100,volume=1.6,adelay={ms}|{ms}[v{i}]')
        flt.append('[m]' + ''.join(f'[v{i}]' for i in range(len(vk))) + f'amix=inputs={len(vk) + 1}:normalize=0:duration=first,alimiter=limit=0.95[a]')
        amap = ['-filter_complex', ';'.join(flt), '-map', '0:v', '-map', '[a]']
    else:
        amap = []
    subprocess.run(['ffmpeg', '-y', '-loglevel', 'error'] + ins + amap + ['-c:v', 'libx264', '-preset', 'medium', '-crf', '23', '-pix_fmt', 'yuv420p', '-c:a', 'aac', '-b:a', '160k', '-shortest', '-movflags', '+faststart', out], check=True)
    subprocess.run(['node', js, wd, 'thumb'], check=True)
    shutil.rmtree(fr, ignore_errors=True)
    return T


def upload(d, mp4, thumb, fmt='ngang'):
    size = os.path.getsize(mp4)
    s = api('POST', '/yt-start', {'id': d['id'], 'bytes': size})
    if 'upload_url' not in s:
        raise RuntimeError('Không mở được phiên tải lên: ' + json.dumps(s, ensure_ascii=False)[:300])
    r = curl(['-X', 'PUT', '-H', 'Content-Type: video/mp4', '--data-binary', '@' + mp4, s['upload_url']], timeout=900)
    vid = json.loads(r).get('id')
    if not vid:
        raise RuntimeError('YouTube không trả mã video: ' + r[:300].decode(errors='replace'))
    return api('POST', '/yt-done', {'id': d['id'], 'video_id': vid, 'fmt': fmt}, {'thumb': thumb})


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('--list', action='store_true')
    ap.add_argument('--id', type=int)
    ap.add_argument('--auto', action='store_true', help='làm các tin còn lượt hôm nay')
    ap.add_argument('--upload', action='store_true')
    ap.add_argument('--doc', action='store_true', help='video dọc 9:16 (Shorts); mặc định video ngang 16:9')
    ap.add_argument('--out', default=os.path.join(os.getcwd(), 'video-out'))
    a = ap.parse_args()
    q = api('GET', '/yt-queue?n=6')
    if a.list:
        print('Kết nối:', q['connected'], '· còn lượt hôm nay:', q['left_today'])
        for x in q['items']:
            print(x['id'], len(x['images']), 'ảnh', '· tọa độ' if x.get('lat') else '', '·', len(x.get('nearby') or []), 'tiện ích ·', x['title'][:70])
        return
    items = [x for x in q['items'] if not a.id or x['id'] == a.id]
    if a.id and not items and not a.upload:  # dựng lại để xem (không đăng) tin đã có video
        items = [api('GET', f'/yt-data?id={a.id}')]
        if not items[0].get('id'):
            sys.exit('Không lấy được dữ liệu tin: ' + json.dumps(items[0], ensure_ascii=False)[:200])
    if a.id and not items:
        sys.exit(f'Tin {a.id} không có trong danh sách chờ (chưa đồng ý dùng ảnh, ít ảnh, đã có video hoặc đang ẩn).')
    if a.auto:
        items = items[:q['left_today']] if a.upload else items[:1]
    else:
        items = items[:1]
    if a.upload and not q['connected']:
        sys.exit('Chưa kết nối kênh YouTube trong Điều hành → YouTube.')
    res = []
    for d in items:
        wd = os.path.join(a.out, str(d['id']))
        print('▶ Tin', d['id'], d['title'][:60])
        D = build(d, wd, 'doc' if a.doc else 'ngang')
        vo = voices(D, wd)
        mp4 = os.path.join(a.out, f"video-{d['id']}.mp4")
        T = render(wd, mp4, vo=vo)
        print(f'  ✓ {mp4} ({T:.0f}s, {os.path.getsize(mp4) / 1e6:.1f} MB)')
        r = {'id': d['id'], 'file': mp4, 'secs': round(T)}
        if a.upload:
            u = upload(d, mp4, os.path.join(wd, 'thumb.jpg'), 'doc' if a.doc else 'ngang')
            print('  ✓ Đã đăng:', json.dumps(u, ensure_ascii=False))
            r['youtube'] = u
            shutil.rmtree(wd, ignore_errors=True)
        res.append(r)
    print(json.dumps(res, ensure_ascii=False))


if __name__ == '__main__':
    main()

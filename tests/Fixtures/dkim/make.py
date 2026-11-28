# Tạo lại thư mẫu: python make.py <thư mục có dk.pem, dk1.pem (openssl genrsa -traditional 2048)> tests/Fixtures/dkim; in khóa công khai ra (ghi vào sel.pub, other.pub). Ký bằng dkimpy, độc lập với code PHP (MailAuthTest).
import dkim, sys, base64, subprocess
S, OUT = sys.argv[1], sys.argv[2]
key = open(S + '/dk.pem', 'rb').read().replace(b'\r\n', b'\n')

def msg(headers, body):
    return ('\r\n'.join(headers) + '\r\n\r\n' + body).encode()

base = [
    'From: "Ana Tran (UIT)" <Ana@Sender.Test>',
    'To: Team <team@other.test>,\r\n\tX+P3@Inbox.Kairo.Test',
    'Subject:   Lab   report\t due ',
    'Date: Sun, 29 Nov 2026 10:00:00 +0700',
    'Message-ID: <m1@sender.test>',
    'MIME-Version: 1.0',
    'Content-Type: multipart/mixed; boundary="b1"',
]
body = ('--b1\r\nContent-Type: text/plain; charset=utf-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n'
        'Nộp báo cáo   trước thứ Sáu.  \r\nCảm ơn\t\r\n\r\n'
        '--b1\r\nContent-Type: text/plain; name="notes.txt"\r\nContent-Disposition: attachment; filename="notes.txt"\r\n'
        'Content-Transfer-Encoding: base64\r\n\r\n' + base64.b64encode(b'hello notes').decode() + '\r\n--b1--\r\n\r\n\r\n')
gmail_h = [b'content-type', b'from', b'to', b'cc', b'subject', b'message-id', b'date', b'from', b'cc']

def write(name, m, **kw):
    kw.setdefault('include_headers', gmail_h)
    sig = dkim.sign(m, b'sel', kw.pop('domain', b'sender.test'), kw.pop('key', key), **kw)
    open(OUT + '/' + name + '.eml', 'wb').write(sig + m)

write('relaxed', msg(base, body), canonicalize=(b'relaxed', b'relaxed'))
simple = ['From: ana@sender.test', 'To: ta@uit.test', 'Cc:  X@inbox.kairo.test', 'Subject: Simple', 'Message-ID: <m2@sender.test>']
write('simple', msg(simple, 'Line one  \r\n\r\nLine two\r\n\r\n\r\n'), canonicalize=(b'simple', b'simple'))
write('sha1', msg(base, body), signature_algorithm=b'rsa-sha1')
write('length', msg(base, body), length=True)
write('no-message-id', msg(base, body), include_headers=[b'content-type', b'from', b'to', b'cc', b'subject'])
write('other-domain', msg(base, body), domain=b'other.test')
pub = subprocess.run(['openssl', 'rsa', '-in', S + '/dk.pem', '-pubout', '-outform', 'DER'], capture_output=True).stdout
print('p=' + base64.b64encode(pub).decode())
pub1 = subprocess.run(['openssl', 'rsa', '-in', S + '/dk1.pem', '-pubout', '-outform', 'DER'], capture_output=True).stdout
print('other=' + base64.b64encode(pub1).decode())

import subprocess, functools
_p = subprocess.Popen(['hunspell', '-a', '-d', 'en_GB,en_US'], stdin=subprocess.PIPE, stdout=subprocess.PIPE, text=True, bufsize=1)
_p.stdout.readline()

@functools.lru_cache(maxsize=None)
def ok(word):
    _p.stdin.write('^' + word + '\n'); _p.stdin.flush()
    res = []
    while True:
        l = _p.stdout.readline()
        if l.strip() == '':
            break
        res.append(l)
    return all(r[0] in '*+-' for r in res)

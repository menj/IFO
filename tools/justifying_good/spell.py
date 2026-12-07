"""hunspell (en_GB and en_US) as a word check; one hunspell process for each Python process."""
import functools
import os
import subprocess

_p = None
_pid = None


def _proc():
    global _p, _pid
    if _p is None or _pid != os.getpid():
        _p = subprocess.Popen(['hunspell', '-a', '-d', 'en_GB,en_US'], stdin=subprocess.PIPE, stdout=subprocess.PIPE,
                              text=True, bufsize=1)
        _p.stdout.readline()
        _pid = os.getpid()
    return _p


_EXTRA = {w.strip() for w in open(os.path.join(os.path.dirname(os.path.abspath(__file__)), 'words.txt'))
          if w.strip() and not w.startswith('#')}


@functools.lru_cache(maxsize=None)
def ok(word):
    if word in _EXTRA or word.replace('’', "'") in _EXTRA:
        return True
    p = _proc()
    p.stdin.write('^' + word + '\n')
    p.stdin.flush()
    res = []
    while True:
        line = p.stdout.readline()
        if line.strip() == '':
            break
        res.append(line)
    return all(r[0] in '*+-' for r in res)

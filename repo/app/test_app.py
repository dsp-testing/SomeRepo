from app.user import authenticate
from app.files import read_file_content
from app.utils import greet, add

def test_auth():
    assert authenticate('admin', 'admin123')
    assert not authenticate('admin', 'wrong')
    assert authenticate('user', 'userpass')

def test_file():
    content = read_file_content('app/data.txt')
    assert 'sample data file' in content

def test_utils():
    assert greet('World') == 'Hello, World!'
    assert add(2, 3) == 5

if __name__ == "__main__":
    test_auth()
    test_file()
    test_utils()
    print("All tests passed.")

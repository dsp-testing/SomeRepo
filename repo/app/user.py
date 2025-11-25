users = {
    'admin': 'admin123',
    'user': 'userpass'
}

def authenticate(username, password):
    if username in users and users[username] == password:
        return True
    return False

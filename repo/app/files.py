import os

def read_file_content(filename):
    with open(filename, 'r') as f:
        return f.read()

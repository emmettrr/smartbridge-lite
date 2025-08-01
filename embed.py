import sys
import json
from sentence_transformers import SentenceTransformer

def main():
    if len(sys.argv) < 2:
        print("Error: Missing text input", file=sys.stderr)
        sys.exit(1)

    content = sys.argv[1]
    model = SentenceTransformer('all-MiniLM-L6-v2')
    embedding = model.encode(content)

    print(",".join(map(str, embedding)))

if __name__ == '__main__':
    main()

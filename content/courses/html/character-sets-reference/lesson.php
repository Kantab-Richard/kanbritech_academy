<h2>Understand the topic</h2>
<p>A character repertoire defines characters, while an encoding defines how those characters are represented as bytes. Unicode assigns code points across many writing systems, and UTF-8 encodes those code points. UTF-8 is compatible with ASCII for basic English letters and punctuation. Character references and encoding declarations are related to text handling but serve different roles.</p>
<h2>Worked example</h2>
<pre><code>&lt;table&gt;&lt;caption&gt;Text encoding concepts&lt;/caption&gt;&lt;tr&gt;&lt;th scope=&quot;col&quot;&gt;Term&lt;/th&gt;&lt;th scope=&quot;col&quot;&gt;Meaning&lt;/th&gt;&lt;/tr&gt;&lt;tr&gt;&lt;td&gt;Unicode&lt;/td&gt;&lt;td&gt;A standardized repertoire of characters and code points&lt;/td&gt;&lt;/tr&gt;&lt;tr&gt;&lt;td&gt;UTF-8&lt;/td&gt;&lt;td&gt;A variable-length encoding of Unicode&lt;/td&gt;&lt;/tr&gt;&lt;tr&gt;&lt;td&gt;ASCII&lt;/td&gt;&lt;td&gt;A small repertoire represented by values 0 to 127&lt;/td&gt;&lt;/tr&gt;&lt;tr&gt;&lt;td&gt;Character reference&lt;/td&gt;&lt;td&gt;Markup syntax such as &amp;amp;copy; for a character&lt;/td&gt;&lt;/tr&gt;&lt;/table&gt;</code></pre>
<p>Saving as UTF-8 and declaring UTF-8 prevents many text-decoding problems. Language information still belongs in lang, not charset.</p>
<h2>Practice</h2>
<p>Distinguish a Unicode code point from the bytes used to save it.</p>
<details><summary>Show a suggested answer</summary><pre><code>A code point identifies a character abstractly. An encoding such as UTF-8 maps that code point to one or more bytes.</code></pre></details>
<h2>Common mistake</h2>
<p>Do not assume every non-English character needs an HTML entity. Correctly encoded Unicode text is usually appropriate.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
